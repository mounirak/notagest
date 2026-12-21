<?php

namespace Tests\Feature;

use App\Models\Employe;
use App\Models\FichePaie;
use App\Models\User;
use Database\Seeders\EmployeSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaieTest extends TestCase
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

    private function creerFicheSalmaNovembre(): FichePaie
    {
        $this->actingAs($this->notaire)->post('/paie', [
            'employe_id' => $this->salma->id, 'mois' => '2026-11',
        ])->assertSessionHasNoErrors();

        return FichePaie::where('employe_id', $this->salma->id)->firstOrFail();
    }

    // NF09 : Salma, novembre 2026, 6000 + prime 500 - retenue 200 = 6300 DH
    public function test_nf09_salma_novembre_2026_net_6300(): void
    {
        $fiche = $this->creerFicheSalmaNovembre();
        $this->assertEquals(6000, $fiche->salaire_base);
        $this->assertSame('2026-11-01', $fiche->mois->format('Y-m-d'));

        $this->post("/paie/{$fiche->id}/lignes", ['type' => 'prime', 'motif' => 'Prime de rendement', 'montant' => 500]);
        $this->post("/paie/{$fiche->id}/lignes", ['type' => 'retenue', 'motif' => 'Avance sur salaire', 'montant' => 200]);

        $fiche = $fiche->fresh();
        $this->assertEquals(6300, $fiche->net());

        $this->get("/paie/{$fiche->id}")->assertOk()->assertSee('6 300,00 DH');
        $this->get('/paie?mois=2026-11')->assertOk()->assertSee('6 300,00 DH');
    }

    public function test_le_salaire_vient_de_l_historique_applicable_au_mois(): void
    {
        // augmentation à partir de décembre : novembre reste à 6000
        $this->salma->historiqueSalaires()->create(['salaire_base' => 6500, 'date_effet' => '2026-12-01']);

        $fiche = $this->creerFicheSalmaNovembre();
        $this->assertEquals(6000, $fiche->salaire_base);

        $this->post('/paie', ['employe_id' => $this->salma->id, 'mois' => '2026-12'])->assertSessionHasNoErrors();
        $this->assertEquals(6500, FichePaie::whereDate('mois', '2026-12-01')->first()->salaire_base);
    }

    public function test_nf04_une_seule_fiche_par_employe_et_par_mois(): void
    {
        $this->creerFicheSalmaNovembre();

        $this->post('/paie', ['employe_id' => $this->salma->id, 'mois' => '2026-11'])->assertSessionHasErrors();
        $this->assertSame(1, FichePaie::count());

        // l'index unique de la base bloque aussi
        $this->expectException(QueryException::class);
        FichePaie::create(['employe_id' => $this->salma->id, 'mois' => '2026-11-01', 'salaire_base' => 1, 'statut' => 'brouillon']);
    }

    public function test_une_fiche_validee_ne_se_modifie_plus(): void
    {
        $fiche = $this->creerFicheSalmaNovembre();
        $this->post("/paie/{$fiche->id}/lignes", ['type' => 'prime', 'motif' => 'Prime', 'montant' => 500]);
        $ligne = $fiche->lignes()->first();

        $this->patch("/paie/{$fiche->id}/valider")->assertSessionHasNoErrors();
        $this->assertSame('validee', $fiche->fresh()->statut);

        $this->post("/paie/{$fiche->id}/lignes", ['type' => 'prime', 'motif' => 'Autre', 'montant' => 100])->assertSessionHasErrors();
        $this->delete("/paie/{$fiche->id}/lignes/{$ligne->id}")->assertSessionHasErrors();
        $this->assertCount(1, $fiche->lignes()->get());
    }

    public function test_payer_une_fiche_validee(): void
    {
        $fiche = $this->creerFicheSalmaNovembre();

        // pas de paiement avant validation
        $this->patch("/paie/{$fiche->id}/payer", ['date_reglement' => '2026-11-30', 'reference_reglement' => 'VIR-1'])
            ->assertSessionHasErrors();

        $this->patch("/paie/{$fiche->id}/valider");
        $this->patch("/paie/{$fiche->id}/payer", ['date_reglement' => '2026-11-30', 'reference_reglement' => 'VIR-2026-11-004'])
            ->assertSessionHasNoErrors();

        $fiche = $fiche->fresh();
        $this->assertSame('payee', $fiche->statut);
        $this->assertSame('VIR-2026-11-004', $fiche->reference_reglement);
        $this->assertSame('2026-11-30', $fiche->date_reglement->format('Y-m-d'));
    }

    public function test_pas_de_fiche_sans_salaire_pour_le_mois(): void
    {
        // Salma est entrée en mars 2024 : aucun salaire en 2023
        $this->actingAs($this->notaire)->post('/paie', ['employe_id' => $this->salma->id, 'mois' => '2023-06'])
            ->assertSessionHasErrors();
        $this->assertSame(0, FichePaie::count());
    }

    public function test_pages_traduites_et_reservees_au_notaire(): void
    {
        $fiche = $this->creerFicheSalmaNovembre();

        foreach (['en', 'ar'] as $langue) {
            $this->notaire->update(['locale' => $langue]);
            foreach (['/paie?mois=2026-11', '/paie/create', "/paie/{$fiche->id}"] as $page) {
                $this->actingAs($this->notaire)->get($page)->assertOk()->assertDontSee('messages.');
            }
        }

        $secretaire = User::where('email', 'secretaire@notagest.test')->first();
        $this->actingAs($secretaire)->get('/paie')->assertForbidden();
        $this->actingAs($secretaire)->get("/paie/{$fiche->id}")->assertForbidden();
    }
}
