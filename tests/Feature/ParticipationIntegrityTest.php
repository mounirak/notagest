<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ParticipationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_a_participation_does_not_allow_switching_to_an_inactive_client(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $notary = User::factory()->create(['is_active' => true]);
        $original = Client::create(['type' => 'physique', 'nom' => 'Original', 'prenom' => 'A', 'is_active' => true]);
        $other = Client::create(['type' => 'physique', 'nom' => 'Inactive', 'prenom' => 'B', 'is_active' => false]);
        $case = Dossier::create(['reference' => 'INTEGRITY-1', 'type' => 'vente', 'objet' => 'Test', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notary->id]);
        $part = $case->participations()->create(['client_id' => $original->id, 'qualite' => 'vendeur', 'montant_du' => 0]);
        $this->actingAs($staff)->put(route('participations.update', [$case, $part]), ['client_id' => $other->id, 'qualite' => 'vendeur', 'montant_du' => 0])->assertSessionHasErrors('client_id');
        $this->assertDatabaseHas('participations', ['id' => $part->id, 'client_id' => $original->id]);
    }

    public function test_existing_participation_can_be_updated_after_the_client_is_deactivated(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $notary = User::factory()->create(['is_active' => true]);
        $client = Client::create(['type' => 'physique', 'nom' => 'Test', 'prenom' => 'A', 'is_active' => false]);
        $case = Dossier::create(['reference' => 'INTEGRITY-2', 'type' => 'vente', 'objet' => 'Test', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notary->id]);
        $part = $case->participations()->create(['client_id' => $client->id, 'qualite' => 'vendeur', 'montant_du' => 0]);
        $this->actingAs($staff)->put(route('participations.update', [$case, $part]), ['client_id' => $client->id, 'qualite' => 'mandataire', 'montant_du' => 50])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('participations', ['id' => $part->id, 'client_id' => $client->id, 'qualite' => 'mandataire']);
    }
}
