<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SharedNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_navigate_from_dashboard_to_the_modules(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create();
        $staff->assignRole('secretaire');
        $this->actingAs($staff)->get(route('dashboard'))->assertOk()
            ->assertSee(route('clients.index'))->assertSee(route('dossiers.index'));
        $this->get(route('clients.index'))->assertOk()->assertSee(route('dossiers.index'));
        $this->get(route('dossiers.index'))->assertOk()->assertSee(route('clients.index'));
    }

    public function test_client_dashboard_redirects_to_the_portal_with_no_staff_links(): void
    {
        Role::findOrCreate('client');
        $account = User::factory()->create();
        $account->assignRole('client');
        Client::create(['user_id' => $account->id, 'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Test']);
        $this->actingAs($account)->get(route('dashboard'))->assertRedirect(route('espace-client.index'));
        $this->get(route('espace-client.index'))->assertOk()
            ->assertSee(route('espace-client.index'))->assertDontSee(route('clients.index'))->assertDontSee(route('dossiers.index'));
    }

    public function test_shared_language_selector_updates_module_pages_and_rtl(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['locale' => 'fr']);
        $staff->assignRole('secretaire');
        $this->actingAs($staff)->get(route('langue', 'en'))->assertRedirect();
        $this->get(route('clients.index'))->assertOk()->assertSee('lang="en"', false);
        $this->get(route('langue', 'ar'))->assertRedirect();
        $this->get(route('dossiers.index'))->assertOk()->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false);
        $this->get(route('langue', 'fr'))->assertRedirect();
        $this->get(route('clients.index'))->assertOk()->assertSee('lang="fr"', false)->assertSee('dir="ltr"', false);
    }
}
