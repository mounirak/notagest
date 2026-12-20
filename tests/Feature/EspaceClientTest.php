<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EspaceClientTest extends TestCase
{
    use RefreshDatabase;

    private function clientUser(bool $userActive = true, bool $clientActive = true): array
    {
        $user = User::factory()->create(['is_active' => $userActive]);
        Role::findOrCreate('client');
        $user->assignRole('client');
        $client = Client::create(['user_id' => $user->id, 'type' => 'physique', 'nom' => 'Client', 'prenom' => 'Test', 'is_active' => $clientActive]);

        return [$user, $client];
    }

    private function dossier(string $reference): Dossier
    {
        $notaire = User::factory()->create(['is_active' => true]);

        return Dossier::create(['reference' => $reference, 'type' => 'vente', 'objet' => 'Vente test', 'statut' => 'ouvert', 'ouvert_le' => '2026-01-02', 'notaire_id' => $notaire->id]);
    }

    public function test_client_sees_only_own_cases_and_own_role_without_sensitive_data(): void
    {
        [$user, $client] = $this->clientUser();
        [, $other] = $this->clientUser();
        $own = $this->dossier('DOS-OWN');
        $otherCase = $this->dossier('DOS-OTHER');
        $own->clients()->attach($client->id, ['qualite' => 'vendeur', 'montant_du' => 100]);
        $own->clients()->attach($other->id, ['qualite' => 'acheteur', 'montant_du' => 999]);
        $otherCase->clients()->attach($other->id, ['qualite' => 'vendeur', 'montant_du' => 500]);
        $response = $this->actingAs($user)->get('/espace-client');
        $response->assertOk()->assertViewIs('espace-client.index')->assertViewHas('client', fn ($value) => $value->id === $client->id)
            ->assertViewHas('dossiers', fn ($items) => $items->count() === 1 && $items->first()['reference'] === 'DOS-OWN' && $items->first()['qualite'] === 'vendeur')
            ->assertSee('DOS-OWN')->assertSee('vendeur')->assertDontSee('DOS-OTHER')->assertDontSee('999')->assertDontSee('acheteur');
        $this->actingAs($user)->get('/espace-client/dossiers/'.$own->id)->assertOk()->assertViewIs('espace-client.show')
            ->assertViewHas('client', fn ($value) => $value->id === $client->id)
            ->assertViewHas('dossier', fn ($item) => $item['reference'] === 'DOS-OWN' && $item['qualite'] === 'vendeur')
            ->assertSee('DOS-OWN')->assertSee('vendeur')->assertDontSee('999')->assertDontSee('acheteur');
        $this->actingAs($user)->get('/espace-client/dossiers/'.$otherCase->id)->assertNotFound();
    }

    public function test_guest_is_unauthenticated_on_both_routes(): void
    {
        $this->get('/espace-client')->assertRedirect(route('login'));
        $this->get('/espace-client/dossiers/1')->assertRedirect(route('login'));
    }

    public function test_inactive_client_and_inactive_account_are_forbidden(): void
    {
        [$user, $client] = $this->clientUser();
        $dossier = $this->dossier('DOS-INACTIVE');
        $dossier->clients()->attach($client->id, ['qualite' => 'vendeur', 'montant_du' => 0]);
        $client->update(['is_active' => false]);
        $this->actingAs($user)->get('/espace-client')->assertForbidden();
        $this->actingAs($user)->get('/espace-client/dossiers/'.$dossier->id)->assertForbidden();
        $client->update(['is_active' => true]);
        $user->update(['is_active' => false]);
        $this->actingAs($user)->get('/espace-client')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->actingAs($user)->get('/espace-client/dossiers/'.$dossier->id)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_without_client_profile_is_forbidden(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        Role::findOrCreate('client');
        $user->assignRole('client');
        $this->actingAs($user)->get('/espace-client')->assertForbidden();
        $this->actingAs($user)->get('/espace-client/dossiers/1')->assertForbidden();
    }

    public function test_client_with_no_cases_gets_an_empty_list_and_multiple_cases_keep_their_own_roles(): void
    {
        [$user, $client] = $this->clientUser();
        $this->actingAs($user)->get(route('espace-client.index'))->assertOk()->assertViewIs('espace-client.index')->assertViewHas('dossiers', fn ($items) => $items->isEmpty());
        $first = $this->dossier('DOS-FIRST');
        $second = $this->dossier('DOS-SECOND');
        $first->clients()->attach($client->id, ['qualite' => 'vendeur', 'montant_du' => 123]);
        $second->clients()->attach($client->id, ['qualite' => 'acquereur', 'montant_du' => 456]);
        $this->get(route('espace-client.index'))->assertOk()->assertViewHas('dossiers', fn ($items) => $items->count() === 2 && $items[0]['qualite'] === 'vendeur' && $items[1]['qualite'] === 'acquereur');
        $this->get(route('espace-client.show', $second->id))->assertOk()->assertViewHas('dossier', fn ($item) => $item['qualite'] === 'acquereur');
        $this->get(route('espace-client.show', 99999))->assertNotFound();
    }
}
