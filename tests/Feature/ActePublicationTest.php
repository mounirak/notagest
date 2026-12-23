<?php

namespace Tests\Feature;

use App\Models\Acte;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\NotarySignature;
use App\Models\User;
use App\Services\SaleDeedSnapshot;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ActePublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notary_publishes_only_to_selected_current_parties_and_can_revoke_access(): void
    {
        $this->seed(RoleSeeder::class);
        $notary = User::role('notaire')->firstOrFail();
        $secretary = User::role('secretaire')->firstOrFail();
        $anotherNotary = User::factory()->create()->assignRole('notaire');
        $seller = User::role('client')->firstOrFail();
        $buyer = User::factory()->create()->assignRole('client');
        $outsider = User::factory()->create()->assignRole('client');
        $case = Dossier::create([
            'reference' => 'F10-DOSSIER',
            'type' => 'vente',
            'objet' => 'Vente fictive',
            'ouvert_le' => today(),
            'notaire_id' => $notary->id,
        ]);

        $sellerProfile = Client::create(['type' => 'physique', 'nom' => 'Vente démo', 'user_id' => $seller->id]);
        $buyerProfile = Client::create(['type' => 'physique', 'nom' => 'Achat démo', 'user_id' => $buyer->id]);
        $case->participations()->create(['client_id' => $sellerProfile->id, 'qualite' => 'Vendeur']);
        $case->participations()->create(['client_id' => $buyerProfile->id, 'qualite' => 'Acheteur']);
        $outsiderProfile = Client::create(['type' => 'physique', 'nom' => 'Hors dossier', 'user_id' => $outsider->id]);

        $acte = new Acte(['title' => 'Acte à publier', 'locale' => 'fr', 'body' => 'Texte fictif.']);
        $acte->dossier()->associate($case);
        $acte->created_by = $secretary->id;
        $acte->sale_snapshot = app(SaleDeedSnapshot::class)->capture($case);
        $acte->save();

        $publish = route('actes.publication.update', $acte);
        $form = route('actes.publication.edit', $acte);
        $pdf = route('actes.published.pdf', [$acte, 'ar']);
        $documents = route('document-versions.client-index');

        $this->actingAs($notary)->put($publish, ['recipients' => [$seller->id]])->assertConflict();
        $this->assertDatabaseCount('acte_publications', 0);
        $this->post(route('actes.validate', $acte), ['revision' => 1])->assertRedirect();
        $this->put(route('profile.signature.update'), [
            'signature_image' => UploadedFile::fake()->createWithContent('signature.jpg', file_get_contents(__DIR__.'/../Fixtures/notary-signature.jpg')),
        ])->assertRedirect();
        $this->post(route('actes.sign', $acte), [
            'revision' => 2,
            'signed_on' => today()->toDateString(),
            'use_profile_signature' => 1,
            'signature_version' => NotarySignature::findOrFail($notary->id)->version,
        ])->assertRedirect();

        $this->actingAs($secretary)->put($publish, ['recipients' => [$seller->id]])->assertForbidden();
        $this->actingAs($anotherNotary)->get($form)->assertForbidden();
        $this->actingAs($notary)->get($form)->assertOk()
            ->assertSee($seller->email)->assertSee($buyer->email)->assertDontSee($outsider->email);
        $this->from($form)->put($publish, ['recipients' => [$seller->id, $outsider->id]])
            ->assertSessionHasErrors('recipients');
        $this->assertDatabaseCount('acte_publications', 0);

        $this->actingAs($seller)->get($pdf)->assertNotFound();
        $this->actingAs($notary)->put($publish, ['recipients' => [$seller->id]])->assertRedirect($form);
        $this->assertDatabaseHas('acte_publications', ['acte_id' => $acte->id, 'user_id' => $seller->id, 'published_by' => $notary->id]);

        $this->actingAs($seller)->get($documents)->assertOk()->assertSee('Acte à publier');
        $response = $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('/Subtype /Image', $response->getContent());
        $this->get(route('actes.pdf', [$acte, 'ar']))->assertForbidden();

        $this->actingAs($buyer)->get($documents)->assertOk()->assertDontSee('Acte à publier');
        $this->get($pdf)->assertNotFound();

        $sellerProfile->update(['is_active' => false]);
        $this->actingAs($seller)->get($pdf)->assertNotFound();
        $sellerProfile->update(['is_active' => true]);
        $outsiderProfile->update(['user_id' => null]);
        $sellerProfile->update(['user_id' => $outsider->id]);
        $this->actingAs($outsider)->get($pdf)->assertNotFound();
        $sellerProfile->update(['user_id' => $seller->id]);

        $this->actingAs($notary)->put($publish, [])->assertRedirect($form);
        $this->assertDatabaseCount('acte_publications', 0);
        $this->actingAs($seller)->get($documents)->assertOk()->assertDontSee('Acte à publier');
        $this->get($pdf)->assertNotFound();
    }
}
