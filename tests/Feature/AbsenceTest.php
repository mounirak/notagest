<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Employe;
use App\Models\User;
use Database\Seeders\EmployeSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsenceTest extends TestCase
{
    use RefreshDatabase;

    private User $notaire;
    private Employe $salma;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(EmployeSeeder::class);
        $this->notaire = User::where('email', 'notaire@notagest.test')->first();
        $this->salma = Employe::where('matricule', 'EMP-004')->first();
    }

    private function absence(string $debut, string $fin, string $decision = 'en_attente'): Absence
    {
        return Absence::create([
            'employe_id' => $this->salma->id, 'date_debut' => $debut, 'date_fin' => $fin,
            'type' => 'conge', 'decision' => $decision,
        ]);
    }

    public function test_ajouter_une_absence_la_met_en_attente(): void
    {
        $this->actingAs($this->notaire)->post('/absences', [
            'employe_id' => $this->salma->id, 'date_debut' => '2026-11-10', 'date_fin' => '2026-11-12',
            'type' => 'maladie', 'motif' => 'Grippe',
        ])->assertSessionHasNoErrors();

        $this->assertSame('en_attente', Absence::first()->decision);
    }

    public function test_la_date_de_fin_ne_peut_pas_etre_avant_le_debut(): void
    {
        $this->actingAs($this->notaire)->post('/absences', [
            'employe_id' => $this->salma->id, 'date_debut' => '2026-11-12', 'date_fin' => '2026-11-10', 'type' => 'conge',
        ])->assertSessionHasErrors('date_fin');
    }

    public function test_accorder_et_refuser(): void
    {
        $a = $this->absence('2026-11-02', '2026-11-04');
        $b = $this->absence('2026-11-20', '2026-11-21');

        $this->actingAs($this->notaire)->patch("/absences/{$a->id}/accorder")->assertSessionHasNoErrors();
        $this->actingAs($this->notaire)->patch("/absences/{$b->id}/refuser")->assertSessionHasNoErrors();

        $this->assertSame('accorde', $a->fresh()->decision);
        $this->assertSame('refuse', $b->fresh()->decision);
    }

    public function test_deux_absences_accordees_ne_peuvent_pas_se_chevaucher(): void
    {
        $this->absence('2026-11-02', '2026-11-06', 'accorde');
        $chevauche = $this->absence('2026-11-06', '2026-11-09'); // même jour 06/11
        $apres = $this->absence('2026-11-07', '2026-11-09');     // juste après : autorisé

        $this->actingAs($this->notaire)->patch("/absences/{$chevauche->id}/accorder")->assertSessionHasErrors();
        $this->assertSame('en_attente', $chevauche->fresh()->decision);

        $this->actingAs($this->notaire)->patch("/absences/{$apres->id}/accorder")->assertSessionHasNoErrors();
        $this->assertSame('accorde', $apres->fresh()->decision);
    }

    public function test_liste_des_absences_accordees_du_mois(): void
    {
        $this->absence('2026-10-28', '2026-11-03', 'accorde'); // déborde sur novembre
        $this->absence('2026-12-01', '2026-12-02', 'accorde'); // décembre seulement

        $reponse = $this->actingAs($this->notaire)->get('/absences?mois=2026-11')->assertOk();
        $this->assertCount(1, $reponse->viewData('absencesDuMois'));
    }

    public function test_les_pages_n_affichent_pas_de_cle_brute_en_anglais_et_arabe(): void
    {
        $this->absence('2026-11-02', '2026-11-04');

        foreach (['en', 'ar'] as $langue) {
            $this->notaire->update(['locale' => $langue]);
            foreach (['/absences', '/absences/create', '/employes', "/employes/{$this->salma->id}", '/employes/create'] as $page) {
                $this->actingAs($this->notaire)->get($page)->assertOk()->assertDontSee('messages.');
            }
        }
    }

    public function test_la_secretaire_n_a_pas_acces(): void
    {
        $secretaire = User::where('email', 'secretaire@notagest.test')->first();

        $this->actingAs($secretaire)->get('/absences')->assertForbidden();
    }
}
