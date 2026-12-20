<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackendCrudVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_update_and_delete_with_no_dossier(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $client = Client::create(['type' => 'physique', 'nom' => 'Avant', 'prenom' => 'Test', 'cin' => 'BACK001']);
        $this->actingAs($staff)->put(route('clients.update', $client), ['type' => 'physique', 'nom' => 'Apres', 'prenom' => 'Test', 'cin' => 'BACK001'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'nom' => 'Apres']);
        $this->delete(route('clients.destroy', $client))->assertRedirect();
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_dossier_update_participation_update_and_delete(): void
    {
        Role::findOrCreate('secretaire');
        Role::findOrCreate('notaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $notaire = User::factory()->create(['is_active' => true]);
        $notaire->assignRole('notaire');
        $client = Client::create(['type' => 'physique', 'nom' => 'Test', 'prenom' => 'Ali', 'cin' => 'BACK002']);
        $dossier = Dossier::create(['reference' => 'DOS-TEST-CRUD', 'type' => 'vente', 'objet' => 'Avant', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $participation = $dossier->participations()->create(['client_id' => $client->id, 'qualite' => 'vendeur', 'montant_du' => 0]);
        $this->actingAs($staff)->put(route('dossiers.update', $dossier), ['type' => 'vente', 'objet' => 'Apres', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id, 'statut' => 'ouvert'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('dossiers', ['id' => $dossier->id, 'objet' => 'Apres']);
        $this->put(route('participations.update', [$dossier, $participation]), ['client_id' => $client->id, 'qualite' => 'acquereur', 'montant_du' => 250])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('participations', ['id' => $participation->id, 'qualite' => 'acquereur', 'montant_du' => 250]);
        $this->delete(route('dossiers.destroy', $dossier))->assertRedirect();
        $this->assertDatabaseMissing('dossiers', ['id' => $dossier->id]);
        $this->assertDatabaseMissing('participations', ['id' => $participation->id]);
    }
}
