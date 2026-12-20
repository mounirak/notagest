<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ModuleLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_selection_is_saved_in_the_profile_and_reused_in_a_new_session(): void
    {
        Role::findOrCreate('secretaire');
        Role::findOrCreate('client');
        Role::findOrCreate('notaire');
        $staff = User::factory()->create(['is_active' => true, 'locale' => 'fr']);
        $staff->assignRole('secretaire');
        $this->actingAs($staff)->post(route('module-locale.update'), ['locale' => 'en'])->assertRedirect();
        $this->get(route('dossiers.index'))->assertOk()->assertSee('New case');
        $this->post(route('module-locale.update'), ['locale' => 'ar'])->assertRedirect();
        $this->get(route('clients.index'))->assertOk()->assertSee('dir="rtl"', false);
        $this->assertSame('ar', $staff->fresh()->locale);
        $this->flushSession();
        $this->actingAs($staff->fresh())->get(route('clients.index'))->assertOk()->assertSee('dir="rtl"', false);
        $user = User::factory()->create(['is_active' => true, 'locale' => 'fr']);
        $user->assignRole('client');
        Client::create(['user_id' => $user->id, 'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Test']);
        $this->actingAs($user)->post(route('module-locale.update'), ['locale' => 'en'])->assertRedirect();
        $this->get(route('espace-client.index'))->assertOk()->assertSee('My cases');
        $this->post(route('module-locale.update'), ['locale' => 'invalid'])->assertSessionHasErrors('locale');
    }

    public function test_inactive_account_cannot_change_the_language(): void
    {
        Role::findOrCreate('client');
        $user = User::factory()->create(['is_active' => false, 'locale' => 'fr']);
        $user->assignRole('client');
        $this->actingAs($user)->post(route('module-locale.update'), ['locale' => 'ar'])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('fr', $user->fresh()->locale);
    }
}
