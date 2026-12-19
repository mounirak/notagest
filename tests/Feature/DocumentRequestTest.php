<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);

        // Minimal stand-ins for the case and party migrations owned by F02/F03.
        Schema::create('dossiers', function (Blueprint $table) {
            $table->id();
            $table->string('reference');
        });
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->unsignedBigInteger('user_id')->nullable();
        });
        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained();
            $table->foreignId('client_id')->constrained();
            $table->string('role');
        });

        $this->artisan('migrate')->assertSuccessful();
        $this->seed(RoleSeeder::class);
    }

    public function test_staff_can_request_a_document_only_from_a_party_in_the_selected_case(): void
    {
        $case = DB::table('dossiers')->insertGetId(['reference' => 'DOS-TEST-01']);
        $otherCase = DB::table('dossiers')->insertGetId(['reference' => 'DOS-TEST-02']);
        $client = DB::table('clients')->insertGetId(['nom' => 'Client de test']);
        $otherClient = DB::table('clients')->insertGetId(['nom' => 'Autre client']);
        $party = DB::table('participations')->insertGetId([
            'dossier_id' => $case, 'client_id' => $client, 'role' => 'vendeur',
        ]);
        $otherParty = DB::table('participations')->insertGetId([
            'dossier_id' => $otherCase, 'client_id' => $otherClient, 'role' => 'acheteur',
        ]);

        $url = '/demandes-documents';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::role('client')->firstOrFail());
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();

        $staff = User::role('secretaire')->firstOrFail();
        $form = "$url/create?dossier_id=$case";
        $this->actingAs($staff);
        $this->get($form)->assertOk()->assertSee('Client de test')->assertDontSee('Autre client');

        $data = ['dossier_id' => $case, 'participation_id' => $otherParty, 'title' => 'بطاقة التعريف'];
        $this->from($form)->post($url, $data)
            ->assertRedirect($form)->assertSessionHasErrors('participation_id');
        $this->assertDatabaseCount('document_requests', 0);

        $data['participation_id'] = $party;
        $this->post($url, $data)->assertRedirect($url);
        $this->assertDatabaseHas('document_requests', [
            'participation_id' => $party,
            'requested_by' => $staff->id,
            'title' => 'بطاقة التعريف',
            'status' => 'pending',
        ]);
        $this->get($url)->assertOk()->assertSee('بطاقة التعريف')->assertSee('DOS-TEST-01');
    }

    public function test_client_can_replace_a_rejected_file_and_staff_can_accept_the_new_version(): void
    {
        Storage::fake('local');
        $owner = User::role('client')->firstOrFail();
        $other = User::factory()->create(['locale' => 'fr', 'is_active' => true])->assignRole('client');
        $staff = User::role('secretaire')->firstOrFail();
        $case = DB::table('dossiers')->insertGetId(['reference' => 'DOS-09']);
        $client = DB::table('clients')->insertGetId(['nom' => 'Client de test', 'user_id' => $owner->id]);
        $party = DB::table('participations')->insertGetId([
            'dossier_id' => $case, 'client_id' => $client, 'role' => 'vendeur',
        ]);
        $item = DocumentRequest::create([
            'participation_id' => $party, 'requested_by' => $staff->id, 'title' => 'Copie CIN',
        ]);
        $otherItem = DocumentRequest::create([
            'participation_id' => $party, 'requested_by' => $staff->id, 'title' => 'Justificatif',
        ]);
        $url = route('document-versions.show', $item);
        $pdf = fn () => UploadedFile::fake()->createWithContent('piece.pdf', "%PDF-1.4\n%%EOF");

        $this->actingAs($owner);
        $this->get('/mes-documents')->assertOk()->assertSee('Copie CIN');
        $this->get($url)->assertOk();
        $this->from($url)->post($url, [
            'document' => UploadedFile::fake()->createWithContent('note.txt', 'Texte de test'),
        ])->assertSessionHasErrors('document');
        $this->post($url, ['document' => $pdf()])->assertRedirect();

        $first = $item->versions()->sole();
        $firstDownload = route('document-versions.download', [$item, $first->id]);
        $firstReview = route('document-versions.review', [$item, $first->id]);
        Storage::disk('local')->assertExists($first->path);
        $this->get($firstDownload)->assertDownload('document-v1.pdf');
        $this->get(route('document-versions.download', [$otherItem, $first->id]))->assertNotFound();
        $this->patch($firstReview, ['decision' => 'accepted'])->assertForbidden();
        $this->from($url)->post($url, ['document' => $pdf()])->assertSessionHasErrors('document');

        $this->actingAs($other);
        $this->get('/mes-documents')->assertOk()->assertDontSee('Copie CIN');
        $this->get($url)->assertNotFound();
        $this->get($firstDownload)->assertNotFound();
        $this->post($url, ['document' => $pdf()])->assertNotFound();

        $this->actingAs($staff);
        $this->get($firstDownload)->assertDownload();
        $this->from($url)->patch($firstReview, ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->patch($firstReview, ['decision' => 'rejected', 'reason' => 'Image illisible'])->assertRedirect();
        $this->assertDatabaseHas('document_versions', [
            'id' => $first->id, 'status' => 'rejected', 'reviewed_by' => $staff->id,
            'rejection_reason' => 'Image illisible',
        ]);

        $this->actingAs($owner);
        $this->get($url)->assertOk()->assertSee('Image illisible');
        $this->post($url, ['document' => $pdf()])->assertRedirect();
        $second = $item->versions()->where('number', 2)->sole();
        $this->assertNotSame($first->path, $second->path);
        Storage::disk('local')->assertExists([$first->path, $second->path]);

        $this->actingAs($staff);
        $this->from($url)->patch($firstReview, ['decision' => 'accepted'])->assertSessionHasErrors('decision');
        $this->patch(route('document-versions.review', [$item, $second->id]), ['decision' => 'accepted'])
            ->assertRedirect();
        $this->assertDatabaseHas('document_requests', ['id' => $item->id, 'status' => 'accepted']);
        $this->assertSame('rejected', $first->fresh()->status);
        $this->assertSame('accepted', $second->fresh()->status);

        $this->actingAs($owner);
        $this->from($url)->post($url, ['document' => $pdf()])->assertSessionHasErrors('document');
        $this->get($url)->assertOk()->assertSee('Version 1')->assertSee('Version 2');
        $this->assertDatabaseCount('document_versions', 2);
    }
}
