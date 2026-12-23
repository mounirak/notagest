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

    public function test_existing_account_email_can_be_used_without_creating_an_account(): void
    {
        Role::findOrCreate('secretaire');
        Role::findOrCreate('client');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $account = User::factory()->create(['is_active' => true, 'email' => 'existing@example.test']);
        $account->assignRole('client');
        $before = User::count();

        $this->actingAs($staff)->post(route('clients.store'), [
            'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Compte',
            'cin' => 'EXISTING-EMAIL', 'email' => $account->email, 'user_id' => $account->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', ['cin' => 'EXISTING-EMAIL', 'user_id' => $account->id, 'email' => $account->email]);
        $this->assertSame($before, User::count());
    }

    public function test_existing_contact_email_does_not_automatically_link_or_create_an_account(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $account = User::factory()->create(['email' => 'contact@example.test']);
        $before = User::count();

        $this->actingAs($staff)->post(route('clients.store'), [
            'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Contact',
            'cin' => 'CONTACT-EMAIL', 'email' => $account->email,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', ['cin' => 'CONTACT-EMAIL', 'user_id' => null, 'email' => $account->email]);
        $this->assertSame($before, User::count());
    }

    public function test_new_contact_email_does_not_create_or_link_an_account(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $before = User::count();

        $this->actingAs($staff)->post(route('clients.store'), [
            'type' => 'morale', 'raison_sociale' => 'Test Company', 'representant' => 'Test',
            'ice' => 'NEW-EMAIL-ICE', 'email' => 'new-contact@example.test',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', ['ice' => 'NEW-EMAIL-ICE', 'user_id' => null, 'email' => 'new-contact@example.test']);
        $this->assertSame($before, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'new-contact@example.test']);
    }
}
