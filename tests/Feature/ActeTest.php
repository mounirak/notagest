<?php

namespace Tests\Feature;

use App\Models\Acte;
use App\Models\ActTemplate;
use App\Models\Dossier;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActeTest extends TestCase
{
    use RefreshDatabase;

    public function test_deed_requires_responsible_notary_validation_and_locks_after_signature(): void
    {
        $this->seed(RoleSeeder::class);
        $notary = User::role('notaire')->firstOrFail();
        $secretary = User::role('secretaire')->firstOrFail();
        $otherNotary = User::factory()->create()->assignRole('notaire');
        $client = User::role('client')->firstOrFail();
        $case = Dossier::create([
            'reference' => 'F05-TEST',
            'type' => 'vente',
            'objet' => 'Dossier de test',
            'ouvert_le' => today(),
            'notaire_id' => $notary->id,
        ]);
        $template = ActTemplate::create(['title' => 'عقد بيع', 'locale' => 'ar', 'body' => 'نص النموذج']);
        $data = ['title' => $template->title, 'locale' => 'ar', 'body' => 'نص المسودة'];

        $this->actingAs($secretary)->get(route('actes.create', ['template_id' => $template->id]))
            ->assertOk()->assertSee('نص النموذج');
        $this->post(route('actes.store'), $data + ['dossier_id' => $case->id, 'template_id' => $template->id])
            ->assertRedirect();
        $acte = Acte::sole();
        $this->assertSame($template->id, $acte->act_template_id);
        $this->assertSame(Acte::DRAFT, $acte->status);
        $this->get(route('actes.show', $acte))->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('· Brouillon')
            ->assertSee('Acte enregistré.');

        $show = route('actes.show', $acte);
        $validate = route('actes.validate', $acte);
        $sign = route('actes.sign', $acte);
        $edit = route('actes.update', $acte);
        $date = today()->toDateString();
        $this->post($validate, ['revision' => 1])->assertForbidden();
        $this->actingAs($client)->get($show)->assertForbidden();
        $this->actingAs($otherNotary)->post($validate, ['revision' => 1])->assertForbidden();

        $this->actingAs($notary)->from($show)->post($sign, ['revision' => 1, 'signed_on' => $date])
            ->assertSessionHasErrors('revision');
        $this->actingAs($secretary)->put($edit, ['body' => 'نص محدث', 'revision' => 1] + $data)
            ->assertRedirect($show);
        $this->actingAs($notary)->from($show)->post($validate, ['revision' => 1])->assertSessionHasErrors('revision');
        $this->post($validate, ['revision' => 2])->assertRedirect($show);
        $this->assertSame($notary->id, $acte->fresh()->validated_by);
        $this->get($show)->assertSee('· Validé')->assertSee('Enregistrer la signature');

        $this->actingAs($secretary)->from($show)->put($edit, $data + ['revision' => 3])
            ->assertSessionHasErrors('revision');
        $this->post($sign, ['revision' => 3, 'signed_on' => $date])->assertForbidden();

        $this->actingAs($notary)->post(route('actes.reopen', $acte), ['revision' => 3])->assertRedirect($show);
        $this->assertNull($acte->fresh()->validated_at);
        $this->post($validate, ['revision' => 4])->assertRedirect($show);
        $this->from($show)->post($sign, ['revision' => 5, 'signed_on' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors('signed_on');
        $this->post($sign, ['revision' => 5, 'signed_on' => $date])->assertRedirect($show);
        $this->assertDatabaseHas('actes', [
            'id' => $acte->id, 'status' => Acte::SIGNED, 'signed_by' => $notary->id,
            'body' => 'نص محدث',
        ]);
        $this->assertSame($date, $acte->fresh()->signed_on->toDateString());
        $this->get($show)->assertSee('· Signé')->assertSee('L’acte signé est verrouillé.');

        $this->from($show)->put($edit, $data + ['revision' => 6])->assertSessionHasErrors('revision');
        $this->from($show)->post(route('actes.reopen', $acte), ['revision' => 6])->assertSessionHasErrors('revision');
        $this->get(route('actes.edit', $acte))->assertConflict();
        $this->delete(route('dossiers.destroy', $case))->assertSessionHasErrors('dossier');
        $this->assertSame('ouvert', $case->fresh()->statut);
    }
}
