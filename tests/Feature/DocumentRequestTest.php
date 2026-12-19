<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentRequestTest extends TestCase
{
    public function test_staff_can_request_a_document_only_from_a_party_in_the_selected_case(): void
    {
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
        });
        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained();
            $table->foreignId('client_id')->constrained();
            $table->string('role');
        });

        $this->artisan('migrate')->assertSuccessful();
        $this->seed(RoleSeeder::class);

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
}
