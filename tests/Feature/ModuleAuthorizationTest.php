<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ModuleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_are_restricted_to_their_modules_and_inactive_staff_are_denied(): void
    {
        foreach (['notaire', 'secretaire', 'client'] as $role) {
            Role::findOrCreate($role);
        }
        $notaire = User::factory()->create(['is_active' => true]);
        $notaire->assignRole('notaire');
        $secretaire = User::factory()->create(['is_active' => true]);
        $secretaire->assignRole('secretaire');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('client');
        $client = Client::create(['user_id' => $user->id, 'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Test', 'cin' => 'AUTH001']);
        $dossier = Dossier::create(['reference' => 'DOS-AUTH', 'type' => 'vente', 'objet' => 'Test', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $participation = $dossier->participations()->create(['client_id' => $client->id, 'qualite' => 'vendeur', 'montant_du' => 0]);
        Client::create(['user_id' => $notaire->id, 'type' => 'physique', 'nom' => 'Notaire', 'prenom' => 'Test', 'cin' => 'AUTH002']);
        Client::create(['user_id' => $secretaire->id, 'type' => 'physique', 'nom' => 'Secretaire', 'prenom' => 'Test', 'cin' => 'AUTH003']);
        foreach ([$notaire, $secretaire] as $staff) {
            $this->actingAs($staff)->get(route('clients.index'))->assertOk();
            $this->get(route('dossiers.index'))->assertOk();
            $this->get(route('espace-client.index'))->assertForbidden();
            $this->post(route('participations.store', $dossier), [])->assertSessionHasErrors();
            $this->assertTrue(Gate::forUser($staff)->allows('update', $client));
        }
        $this->actingAs($user)->get(route('espace-client.index'))->assertOk();
        $this->get(route('clients.index'))->assertForbidden();
        $this->get(route('dossiers.index'))->assertForbidden();
        $this->post(route('participations.store', $dossier), [])->assertForbidden();
        $this->put(route('participations.update', [$dossier, $participation]), [])->assertForbidden();
        $this->delete(route('participations.destroy', [$dossier, $participation]))->assertForbidden();
        foreach ([$notaire, $secretaire] as $staff) {
            $staff->update(['is_active' => false]);
            $this->actingAs($staff)->get(route('clients.index'))->assertRedirect(route('login'));
            $this->assertGuest();
            $this->actingAs($staff)->get(route('dossiers.index'))->assertRedirect(route('login'));
            $this->actingAs($staff)->patch(route('clients.deactivate', $client))->assertRedirect(route('login'));
            $this->actingAs($staff)->post(route('participations.store', $dossier), [])->assertRedirect(route('login'));
            $this->assertGuest();
            $this->assertTrue($client->fresh()->is_active);
        }
    }

    public function test_only_active_notary_is_authorized_for_archiving(): void
    {
        foreach (['notaire', 'secretaire', 'client'] as $role) {
            Role::findOrCreate($role);
        }
        $notaire = User::factory()->create(['is_active' => true]);
        $notaire->assignRole('notaire');
        $secretaire = User::factory()->create(['is_active' => true]);
        $secretaire->assignRole('secretaire');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('client');
        $dossier = Dossier::create(['reference' => 'DOS-SIGNE', 'type' => 'vente', 'objet' => 'Test', 'statut' => 'signe', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $this->assertTrue(Gate::forUser($notaire)->allows('archive', $dossier));
        $this->assertFalse(Gate::forUser($secretaire)->allows('archive', $dossier));
        $this->assertFalse(Gate::forUser($user)->allows('archive', $dossier));
        $notaire->update(['is_active' => false]);
        $this->assertFalse(Gate::forUser($notaire)->allows('archive', $dossier));
        $notaire->update(['is_active' => true]);
        $dossier->update(['statut' => 'ouvert']);
        $this->assertFalse(Gate::forUser($notaire)->allows('archive', $dossier));
    }
}
