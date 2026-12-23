<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CompteTest extends TestCase
{
    use RefreshDatabase;

    public function test_creer_un_compte_client_lie_a_sa_fiche_et_envoyer_l_invitation(): void
    {
        Notification::fake();
        $this->seed(RoleSeeder::class);
        $notaire = User::where('email', 'notaire@notagest.test')->first();
        $client = Client::create(['type' => 'physique', 'nom' => 'Bennani', 'prenom' => 'Ali']);

        $this->actingAs($notaire)->get('/comptes')->assertOk();
        $this->actingAs($notaire)->get('/comptes/create')->assertOk()->assertSee('Ali Bennani');

        $this->actingAs($notaire)->post('/comptes', [
            'name' => 'Ali Bennani', 'email' => 'ali@exemple.ma', 'role' => 'client',
            'locale' => 'ar', 'client_id' => $client->id,
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'ali@exemple.ma')->first();
        $this->assertTrue($user->hasRole('client'));
        $this->assertSame('ar', $user->locale);
        $this->assertSame($user->id, $client->fresh()->user_id);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_activer_et_desactiver_un_compte(): void
    {
        $this->seed(RoleSeeder::class);
        $notaire = User::where('email', 'notaire@notagest.test')->first();
        $secretaire = User::where('email', 'secretaire@notagest.test')->first();

        $this->actingAs($notaire)->patch("/comptes/{$secretaire->id}/etat");
        $this->assertFalse($secretaire->fresh()->is_active);

        $this->actingAs($notaire)->patch("/comptes/{$secretaire->id}/etat");
        $this->assertTrue($secretaire->fresh()->is_active);

        // le notaire ne peut pas se désactiver lui-même
        $this->actingAs($notaire)->patch("/comptes/{$notaire->id}/etat")->assertSessionHasErrors();
        $this->assertTrue($notaire->fresh()->is_active);
    }

    public function test_la_secretaire_n_a_pas_acces(): void
    {
        $this->seed(RoleSeeder::class);
        $secretaire = User::where('email', 'secretaire@notagest.test')->first();

        $this->actingAs($secretaire)->get('/comptes')->assertForbidden();
    }
}
