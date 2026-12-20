<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DossierAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dossier_pages_do_not_crash_if_notary_role_has_not_been_seeded(): void
    {
        Role::findOrCreate('secretaire');
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole('secretaire');
        $this->actingAs($staff)->get(route('dossiers.index'))->assertOk();
        $this->get(route('dossiers.create'))->assertOk();
    }
}
