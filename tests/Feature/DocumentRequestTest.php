<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\Dossier;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

        $this->artisan('migrate')->assertSuccessful();
        $this->seed(RoleSeeder::class);
    }

    public function test_staff_can_request_a_document_only_from_a_party_in_the_selected_case(): void
    {
        $case = $this->caseId('DOS-TEST-01');
        $otherCase = $this->caseId('DOS-TEST-02');
        $client = DB::table('clients')->insertGetId(['type' => 'physique', 'nom' => 'Client de test']);
        $otherClient = DB::table('clients')->insertGetId(['type' => 'morale', 'raison_sociale' => 'Autre client']);
        $party = DB::table('participations')->insertGetId([
            'dossier_id' => $case, 'client_id' => $client, 'qualite' => 'vendeur',
        ]);
        $otherParty = DB::table('participations')->insertGetId([
            'dossier_id' => $otherCase, 'client_id' => $otherClient, 'qualite' => 'acheteur',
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
        $case = $this->caseId('DOS-09');
        $client = DB::table('clients')->insertGetId(['type' => 'physique', 'nom' => 'Client de test', 'user_id' => $owner->id]);
        $party = DB::table('participations')->insertGetId([
            'dossier_id' => $case, 'client_id' => $client, 'qualite' => 'vendeur',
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
        $this->get(route('document-versions.preview', [$item, $first->id]))->assertNotFound();
        $this->from($url)->patch($firstReview, ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->patch($firstReview, ['decision' => 'rejected', 'reason' => 'Image illisible'])->assertRedirect();
        $this->assertDatabaseHas('document_versions', [
            'id' => $first->id, 'status' => 'rejected', 'reviewed_by' => $staff->id,
            'rejection_reason' => 'Image illisible',
        ]);

        $this->actingAs($owner);
        $this->get($url)->assertOk()->assertSee('Image illisible');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jN1sAAAAASUVORK5CYII=');
        $this->post($url, ['document' => UploadedFile::fake()->createWithContent('piece.png', $png)])->assertRedirect();
        $second = $item->versions()->where('number', 2)->sole();
        $preview = route('document-versions.preview', [$item, $second->id]);
        $this->get($preview)->assertForbidden();
        $this->assertNotSame($first->path, $second->path);
        Storage::disk('local')->assertExists([$first->path, $second->path]);

        $this->actingAs($staff);
        $this->get($url)->assertOk()
            ->assertSee('data-preview-url="'.$preview.'"', false)
            ->assertSee('<dialog id="image-preview"', false)
            ->assertDontSee('src="'.$preview.'"', false);
        $response = $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame($png, $response->streamedContent());
        $this->get(route('document-versions.preview', [$otherItem, $second->id]))->assertNotFound();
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

        DB::table('clients')->where('id', $client)->update(['is_active' => false]);
        $this->get('/mes-documents')->assertOk()->assertDontSee('Copie CIN');
        $this->get($firstDownload)->assertNotFound();

        $replacement = DB::table('clients')->insertGetId(['type' => 'physique', 'nom' => 'Remplaçant']);
        $this->actingAs($staff)->put(route('participations.update', [$case, $party]), [
            'client_id' => $replacement, 'qualite' => 'vendeur', 'montant_du' => 0,
        ])->assertSessionHasErrors('client_id');
        $this->assertDatabaseHas('participations', ['id' => $party, 'client_id' => $client]);
        $this->delete(route('dossiers.destroy', $case))->assertSessionHasErrors('dossier');
    }

    private function caseId(string $reference): int
    {
        return Dossier::create([
            'reference' => $reference,
            'type' => 'vente',
            'objet' => 'Dossier de test',
            'ouvert_le' => today(),
            'notaire_id' => User::role('notaire')->firstOrFail()->id,
        ])->id;
    }
}
