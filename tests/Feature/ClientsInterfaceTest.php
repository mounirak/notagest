<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientsInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_apply_to_all_results_and_selection_stays_in_filtered_list(): void
    {
        Role::findOrCreate('secretaire');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('secretaire');
        $active = Client::create(['type' => 'physique', 'nom' => 'Alpha', 'prenom' => 'Test', 'cin' => 'FILTER01']);
        $company = Client::create(['type' => 'morale', 'raison_sociale' => 'Company Test Entity', 'ice' => 'FILTER02', 'representant' => 'Test']);
        $inactive = Client::create(['type' => 'physique', 'nom' => 'Inactive', 'prenom' => 'Test', 'cin' => 'FILTER03', 'is_active' => false]);
        $this->actingAs($user)->get(route('clients.index', ['type' => 'physique', 'status' => 'inactive', 'selected' => $company->id]))
            ->assertOk()->assertSee('Inactive')->assertDontSee('Company Test Entity')->assertViewHas('clients', fn ($items) => $items->total() === 1 && $items->first()->id === $inactive->id)
            ->assertViewHas('selectedClient', fn ($item) => $item->id === $inactive->id);
        $this->get(route('clients.index', ['q' => 'FILTER02']))->assertOk()->assertSee('Company Test Entity')->assertViewHas('selectedClient', fn ($item) => $item->id === $company->id);
    }
}
