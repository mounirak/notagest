<?php

namespace Tests\Feature;

use App\Models\Employe;
use App\Models\User;
use Database\Seeders\EmployeSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeTest extends TestCase
{
    use RefreshDatabase;

    private User $notaire;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(EmployeSeeder::class);
        $this->notaire = User::where('email', 'notaire@notagest.test')->first();
    }

    public function test_les_pages_du_personnel_s_affichent(): void
    {
        $salma = Employe::where('matricule', 'EMP-004')->first();

        $this->actingAs($this->notaire)->get('/employes')->assertOk()->assertSee('Salma');
        $this->actingAs($this->notaire)->get('/employes/create')->assertOk();
        $this->actingAs($this->notaire)->get("/employes/{$salma->id}")->assertOk()->assertSee('6 000,00 DH');
        $this->actingAs($this->notaire)->get("/employes/{$salma->id}/edit")->assertOk();
    }

    public function test_ajouter_un_employe_cree_son_premier_salaire(): void
    {
        $this->actingAs($this->notaire)->post('/employes', [
            'matricule' => 'EMP-010', 'nom' => 'Berrada', 'prenom' => 'Omar', 'poste' => 'Archiviste',
            'date_entree' => '2026-12-01', 'type_contrat' => 'cdd', 'salaire_base' => 4000,
        ])->assertSessionHasNoErrors();

        $omar = Employe::where('matricule', 'EMP-010')->first();
        $this->assertSame('actif', $omar->statut);
        $this->assertEquals(4000, $omar->salaireA('2026-12-15'));
    }

    public function test_le_matricule_est_unique(): void
    {
        $this->actingAs($this->notaire)->post('/employes', [
            'matricule' => 'EMP-004', 'nom' => 'X', 'prenom' => 'Y', 'poste' => 'Z',
            'date_entree' => '2026-12-01', 'type_contrat' => 'cdi', 'salaire_base' => 1000,
        ])->assertSessionHasErrors('matricule');
    }

    public function test_nouveau_salaire_garde_l_ancien(): void
    {
        $salma = Employe::where('matricule', 'EMP-004')->first();

        $this->actingAs($this->notaire)->post("/employes/{$salma->id}/salaires", [
            'salaire_base' => 6500, 'date_effet' => '2027-01-01',
        ])->assertSessionHasNoErrors();

        $this->assertCount(2, $salma->historiqueSalaires()->get());
        $this->assertEquals(6000, $salma->salaireA('2026-11-01'));
        $this->assertEquals(6500, $salma->salaireA('2027-01-01'));
    }

    public function test_la_sortie_ne_supprime_pas_la_fiche(): void
    {
        $salma = Employe::where('matricule', 'EMP-004')->first();

        $this->actingAs($this->notaire)->patch("/employes/{$salma->id}/sortie", [
            'date_sortie' => '2026-12-31',
        ])->assertSessionHasNoErrors();

        $salma->refresh();
        $this->assertSame('sorti', $salma->statut);
        $this->assertSame('2026-12-31', $salma->date_sortie->format('Y-m-d'));
        $this->assertDatabaseCount('employes', 4);
    }

    public function test_la_secretaire_ne_voit_pas_le_personnel(): void
    {
        $secretaire = User::where('email', 'secretaire@notagest.test')->first();

        $this->actingAs($secretaire)->get('/employes')->assertForbidden();
    }
}
