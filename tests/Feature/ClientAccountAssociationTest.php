<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientAccountAssociationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_client_role_accounts_can_be_associated_and_staff_authorization_is_required(): void
    {
        foreach (['notaire', 'secretaire', 'client'] as $role) {
            Role::findOrCreate($role);
        }
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $notary = User::factory()->create(['is_active' => true]);
        $notary->assignRole('notaire');
        $account = User::factory()->create(['is_active' => true]);
        $account->assignRole('client');
        $data = ['type' => 'physique', 'nom' => 'Association', 'prenom' => 'Test', 'cin' => 'ASSOCIATION1'];

        $this->actingAs($staff)->post(route('clients.store'), $data + ['user_id' => $notary->id])->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('clients', ['cin' => 'ASSOCIATION1']);
        $this->post(route('clients.store'), $data + ['user_id' => $account->id])->assertSessionHasNoErrors();
        $client = Client::where('cin', 'ASSOCIATION1')->firstOrFail();
        $this->assertSame($account->id, $client->user_id);
        $this->put(route('clients.update', $client), $data + ['user_id' => $notary->id])->assertSessionHasErrors('user_id');
        $this->assertSame($account->id, $client->fresh()->user_id);
        $this->actingAs($account)->put(route('clients.update', $client), $data + ['user_id' => $account->id])->assertForbidden();
        $this->assertSame($account->id, $client->fresh()->user_id);
    }
}
