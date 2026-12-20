<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientTypeValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_identifier_from_other_client_type_does_not_block_creation(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        Client::create(['type' => 'physique', 'nom' => 'A', 'prenom' => 'B', 'cin' => 'EXISTING-CIN']);
        Client::create(['type' => 'morale', 'raison_sociale' => 'Existante', 'ice' => 'EXISTING-ICE', 'representant' => 'R']);
        $this->actingAs($staff)->post(route('clients.store'), ['type' => 'morale', 'raison_sociale' => 'Nouvelle', 'ice' => 'NEW-ICE', 'representant' => 'R', 'cin' => 'EXISTING-CIN'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clients', ['type' => 'morale', 'ice' => 'NEW-ICE', 'cin' => null]);
        $this->post(route('clients.store'), ['type' => 'physique', 'nom' => 'Test', 'prenom' => 'A', 'cin' => 'NEW-CIN', 'ice' => 'EXISTING-ICE'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clients', ['type' => 'physique', 'cin' => 'NEW-CIN', 'ice' => null]);
    }
}
