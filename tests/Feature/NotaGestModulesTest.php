<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotaGestModulesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        Role::findOrCreate('secretaire');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('secretaire');

        return $user;
    }

    public function test_clients_can_be_created_and_identifiers_are_unique(): void
    {
        $this->actingAs($this->staff());
        $physical = ['type' => 'physique', 'nom' => 'Alaoui', 'prenom' => 'Ali', 'cin' => 'AB123'];
        $company = ['type' => 'morale', 'raison_sociale' => 'Entreprise', 'ice' => '123456789', 'representant' => 'Ali'];
        $this->post(route('clients.store'), $physical)->assertRedirect();
        $this->post(route('clients.store'), $company)->assertRedirect();
        $this->post(route('clients.store'), $physical)->assertSessionHasErrors('cin');
        $this->post(route('clients.store'), $company)->assertSessionHasErrors('ice');
        $this->assertDatabaseCount('clients', 2);
    }

    public function test_dossier_requires_parties_and_clients_can_participate_in_multiple_dossiers(): void
    {
        $this->actingAs($this->staff());
        $notaire = User::factory()->create();
        Role::findOrCreate('notaire');
        $notaire->assignRole('notaire');
        $a = Client::create(['type' => 'physique', 'nom' => 'A', 'prenom' => 'A', 'cin' => 'A']);
        $b = Client::create(['type' => 'physique', 'nom' => 'B', 'prenom' => 'B', 'cin' => 'B']);
        $data = ['type' => 'vente', 'objet' => 'Vente', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id];
        $this->post(route('dossiers.store'), $data)->assertSessionHasErrors('participations');
        $data['participations'] = [['client_id' => $a->id, 'qualite' => 'vendeur', 'montant_du' => 0], ['client_id' => $b->id, 'qualite' => 'acquereur', 'montant_du' => 0]];
        $this->post(route('dossiers.store'), $data)->assertRedirect();
        $data['participations'] = [['client_id' => $a->id, 'qualite' => 'acquereur', 'montant_du' => 0]];
        $this->post(route('dossiers.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('dossiers', 2);
        $this->assertDatabaseCount('participations', 3);
    }

    public function test_client_access_is_denied_and_staff_can_deactivate(): void
    {
        Role::findOrCreate('client');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('client');
        $this->actingAs($user)->get(route('clients.index'))->assertForbidden();
        $staff = $this->staff();
        $client = Client::create(['type' => 'physique', 'nom' => 'A', 'prenom' => 'B', 'cin' => 'C']);
        $this->actingAs($staff)->patch(route('clients.deactivate', $client))->assertRedirect();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'is_active' => false]);
    }

    public function test_participations_cannot_be_duplicated_or_removed_if_last(): void
    {
        $this->actingAs($this->staff());
        Role::findOrCreate('notaire');
        $notaire = User::factory()->create();
        $notaire->assignRole('notaire');
        $client = Client::create(['type' => 'physique', 'nom' => 'A', 'prenom' => 'B', 'cin' => 'X']);
        $dossier = Dossier::create(['reference' => 'DOS-TEST', 'type' => 'vente', 'objet' => 'Vente', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $part = $dossier->participations()->create(['client_id' => $client->id, 'qualite' => 'vendeur', 'montant_du' => 100]);
        $this->post(route('participations.store', $dossier), ['client_id' => $client->id, 'qualite' => 'autre', 'montant_du' => 0])->assertSessionHasErrors('client_id');
        $this->delete(route('participations.destroy', [$dossier, $part]))->assertSessionHasErrors();
        $this->delete(route('clients.destroy', $client))->assertSessionHasErrors();
        $this->assertDatabaseHas('participations', ['id' => $part->id]);
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_signing_and_archiving_cannot_be_forced(): void
    {
        $this->actingAs($this->staff());
        Role::findOrCreate('notaire');
        $notaire = User::factory()->create();
        $notaire->assignRole('notaire');
        $dossier = Dossier::create(['reference' => 'DOS-TEST', 'type' => 'vente', 'objet' => 'Vente', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $data = ['type' => 'vente', 'objet' => 'Vente', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id];
        foreach (['signe', 'archive'] as $status) {
            $this->put(route('dossiers.update', $dossier), $data + ['statut' => $status])->assertSessionHasErrors('statut');
        }
        $this->assertDatabaseHas('dossiers', ['id' => $dossier->id, 'statut' => 'ouvert']);
    }

    public function test_staff_can_render_all_module_pages_in_each_language(): void
    {
        $staff = $this->staff();
        Role::findOrCreate('notaire');
        $notaire = User::factory()->create(['is_active' => true]);
        $notaire->assignRole('notaire');
        $client = Client::create(['type' => 'physique', 'nom' => 'Test', 'prenom' => 'Client', 'cin' => 'UI123']);
        $dossier = Dossier::create(['reference' => 'DOS-UI', 'type' => 'vente', 'objet' => 'Vente', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-01', 'notaire_id' => $notaire->id]);
        $dossier->participations()->create(['client_id' => $client->id, 'qualite' => 'vendeur', 'montant_du' => 0]);
        foreach (['fr', 'en', 'ar'] as $locale) {
            $staff->update(['locale' => $locale]);
            foreach ([route('clients.index'), route('clients.create'), route('clients.show', $client), route('clients.edit', $client), route('dossiers.index'), route('dossiers.create'), route('dossiers.show', $dossier), route('dossiers.edit', $dossier)] as $url) {
                $response = $this->actingAs($staff)->get($url)->assertOk();
                if ($locale === 'ar') {
                    $response->assertSee('dir="rtl"', false);
                    $response->assertSee(str_contains($url, '/clients') ? 'العملاء' : 'الملفات');
                }
                if ($locale === 'fr' && $url === route('clients.index')) {
                    $response->assertSee('État');
                }
            }
        }
    }
}
