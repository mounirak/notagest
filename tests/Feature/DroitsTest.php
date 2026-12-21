<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DroitsTest extends TestCase
{
    use RefreshDatabase;

    // pages réservées au notaire
    private array $pagesNotaire = ['/employes', '/absences', '/paie', '/comptes'];

    public function test_le_notaire_accede_a_ses_modules(): void
    {
        $this->seed(RoleSeeder::class);
        $notaire = User::where('email', 'notaire@notagest.test')->first();

        foreach ($this->pagesNotaire as $page) {
            $this->actingAs($notaire)->get($page)->assertOk();
        }
    }

    public function test_la_secretaire_et_le_client_recoivent_403(): void
    {
        $this->seed(RoleSeeder::class);

        foreach (['secretaire@notagest.test', 'client@notagest.test'] as $email) {
            $user = User::where('email', $email)->first();

            foreach ($this->pagesNotaire as $page) {
                $this->actingAs($user)->get($page)->assertForbidden();
            }
        }
    }
}
