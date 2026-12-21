<?php

namespace Tests\Feature;

use App\Models\Acte;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\NotarySignature;
use App\Models\User;
use App\Services\LocalizedPdf;
use App\Services\DeedPartyRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SaleDeedPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_deed_roles_are_localized_and_custom_roles_are_preserved(): void
    {
        $this->assertSame('الواهبة', DeedPartyRole::translate('Donatrice', 'ar'));
        $this->assertSame('Heir', DeedPartyRole::translate('Héritière', 'en'));
        $this->assertSame('Mandataire', DeedPartyRole::translate('الوكيل', 'fr'));
        $this->assertSame('Founding partner', DeedPartyRole::translate('Associée fondatrice', 'en'));
        $this->assertSame('Rôle libre', DeedPartyRole::translate('Rôle libre', 'ar'));
    }

    public function test_other_case_types_have_a_structured_deed_and_localized_pdf(): void
    {
        $this->seed(RoleSeeder::class);
        $notary = User::role('notaire')->firstOrFail();
        $client = User::role('client')->firstOrFail();
        $party = Client::create(['type' => 'physique', 'nom' => 'Partie fictive', 'user_id' => $client->id]);
        $this->actingAs(User::role('secretaire')->firstOrFail());
        $this->get(route('actes.index'))->assertOk()
            ->assertSee('href="'.route('actes.create', ['structure' => 1]).'"', false)
            ->assertDontSee('href="'.route('actes.create').'"', false);
        $this->get(route('actes.create', ['structure' => 1]))->assertOk()->assertSee('Type d’acte')
            ->assertSee('Acte de donation')->assertSee('Acte de succession')
            ->assertSee('Acte de constitution de société')->assertSee('Procuration');

        foreach (['donation', 'succession', 'constitution', 'procuration'] as $type) {
            $dossier = Dossier::create([
                'reference' => 'DOC-'.$type, 'type' => $type, 'objet' => 'Objet fictif',
                'ouvert_le' => today(), 'notaire_id' => $notary->id,
            ]);
            $dossier->participations()->create(['client_id' => $party->id, 'qualite' => 'Partie intéressée']);
            $data = ['dossier_id' => $dossier->id, 'title' => 'Texte de démonstration', 'locale' => 'fr', 'body' => 'Texte fictif.'];
            $this->post(route('actes.store'), $data + ['deed_type' => 'vente'])->assertSessionHasErrors('dossier_id');
            $this->post(route('actes.store'), $data + ['deed_type' => $type])->assertRedirect();
            $acte = $dossier->actes()->sole();
            $this->assertSame($type, $acte->sale_snapshot['type']);
            $this->assertSame('Partie intéressée', $acte->sale_snapshot['other_parties'][0]['role']);

            foreach (['fr', 'en', 'ar'] as $locale) {
                $this->get(route('actes.pdf', [$acte, $locale]))->assertOk()
                    ->assertHeader('Content-Type', 'application/pdf')
                    ->assertHeader('Content-Disposition', 'inline; filename="acte-'.$type.'-'.$acte->id.'-'.$locale.'.pdf"');
            }
        }

        $this->actingAs($notary)->post(route('actes.validate', $acte), ['revision' => 1])->assertRedirect();
        $this->post(route('actes.sign', $acte), ['revision' => 2, 'signed_on' => today()->toDateString()])->assertRedirect();
        $this->put(route('actes.publication.update', $acte), ['recipients' => [$client->id]])->assertRedirect();
        $this->actingAs($client)->get(route('actes.published.pdf', [$acte, 'ar']))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_sale_pdf_uses_saved_parties_in_all_languages_and_stays_private(): void
    {
        $this->seed(RoleSeeder::class);
        $notary = User::role('notaire')->firstOrFail();
        $secretary = User::role('secretaire')->firstOrFail();
        $case = Dossier::create([
            'reference' => 'VENTE-PDF-TEST',
            'type' => 'vente',
            'objet' => 'Vente de matériel fictif',
            'ouvert_le' => today(),
            'notaire_id' => $notary->id,
        ]);
        $seller = Client::create(['nom' => 'Vendeur fictif', 'type' => 'physique', 'cin' => 'TEST-001']);
        $buyer = Client::create([
            'type' => 'morale', 'raison_sociale' => 'شركة تجريبية', 'ice' => 'TEST-002',
        ]);
        $case->participations()->create(['client_id' => $seller->id, 'qualite' => 'Vendeur']);

        $data = [
            'dossier_id' => $case->id,
            'sale_mode' => 1,
            'title' => 'Acte de vente de démonstration',
            'locale' => 'ar',
            'body' => "ثمن البيع 1250 MAD\nشروط تجريبية فقط.",
        ];

        $this->actingAs($secretary)->get(route('actes.create', ['vente' => 1]))
            ->assertOk()->assertSee('Nouvel acte de vente');
        $preview = route('actes.sale-preview', $case);
        $this->getJson($preview)->assertUnprocessable()->assertJsonValidationErrors('dossier_id');
        $this->post(route('actes.store'), $data)->assertSessionHasErrors('dossier_id');
        $case->participations()->create(['client_id' => $buyer->id, 'qualite' => 'المشتري']);
        $this->getJson($preview)->assertOk()
            ->assertJsonPath('reference', 'VENTE-PDF-TEST')
            ->assertJsonPath('sellers.0', 'Vendeur fictif')
            ->assertJsonPath('buyers.0', 'شركة تجريبية')
            ->assertDontSee('TEST-001');
        $this->post(route('actes.store'), $data)->assertRedirect();
        $acte = Acte::sole();
        $this->assertSame('VENTE-PDF-TEST', $acte->sale_snapshot['reference']);
        $this->assertSame('Vendeur fictif', $acte->sale_snapshot['sellers'][0]['name']);
        $this->assertSame('شركة تجريبية', $acte->sale_snapshot['buyers'][0]['name']);
        $this->get(route('actes.show', $acte))->assertOk()->assertSee('PDF');
        $this->get(route('actes.index'))->assertOk()
            ->assertSee(route('actes.pdf', [$acte, 'fr']));

        $this->post(route('actes.store'), ['sale_mode' => 0] + $data)->assertRedirect();
        $regularDraft = Acte::latest('id')->firstOrFail();
        $this->assertNull($regularDraft->sale_snapshot);
        $this->get(route('actes.index'))->assertSee('Préparer le PDF de vente');
        $this->put(route('actes.update', $regularDraft), $data + ['revision' => 1, 'refresh_sale' => 1])
            ->assertRedirect(route('actes.show', $regularDraft));
        $this->assertSame('VENTE-PDF-TEST', $regularDraft->fresh()->sale_snapshot['reference']);
        $translate = route('actes.translation.update', [$regularDraft, 'ar']);
        $this->get(route('actes.translation.edit', [$regularDraft, 'ar']))->assertOk();
        $this->put($translate, [
            'revision' => 2,
            'title' => 'عقد تجريبي',
            'body' => 'شروط البيع بالعربية',
            'subject' => 'معدات تجريبية',
            'parties' => ['sellers' => [['name' => 'البائع التجريبي']]],
        ])->assertRedirect();
        $this->assertSame('شروط البيع بالعربية', $regularDraft->fresh()->sale_snapshot['translations']['ar']['body']);

        $seller->update(['nom' => 'Vendeur mis à jour']);
        $this->put(route('actes.update', $acte), $data + ['revision' => 1, 'refresh_sale' => 1])
            ->assertRedirect(route('actes.show', $acte));
        $this->assertSame('Vendeur mis à jour', $acte->fresh()->sale_snapshot['sellers'][0]['name']);

        $this->actingAs($notary)->post(route('actes.validate', $acte), ['revision' => 2])
            ->assertRedirect(route('actes.show', $acte));
        $signUrl = route('actes.sign', $acte);
        $signatureData = ['revision' => 3, 'signed_on' => today()->toDateString()];
        $profile = route('profile.signature.update');
        $this->actingAs($secretary)->get(route('profile.signature.edit'))->assertForbidden();
        $this->actingAs($notary)->get(route('profile.signature.edit'))->assertOk()
            ->assertSee('name="signature_image"', false);
        $this->put($profile, [
            'signature_image' => UploadedFile::fake()->createWithContent('invalid.jpg', 'Not an image.'),
        ])->assertSessionHasErrors('signature_image');
        $this->assertSame(Acte::VALIDATED, $acte->fresh()->status);
        $this->assertNull($acte->fresh()->signatureImage);

        $jpeg = file_get_contents(__DIR__.'/../Fixtures/notary-signature.jpg');
        $upload = fn () => UploadedFile::fake()->createWithContent('signature.jpg', $jpeg);
        $this->put($profile, ['signature_image' => $upload()])->assertRedirect();
        $oldVersion = NotarySignature::findOrFail($notary->id)->version;
        $this->put($profile, ['signature_image' => $upload()])->assertRedirect();
        $version = NotarySignature::findOrFail($notary->id)->version;
        $this->assertNotSame($oldVersion, $version);
        $this->get(route('actes.show', $acte))->assertOk()
            ->assertSee('name="use_profile_signature"', false)->assertDontSee('name="signature_image"', false);
        $this->post($signUrl, $signatureData + ['use_profile_signature' => 1, 'signature_version' => $oldVersion])
            ->assertSessionHasErrors('signature_version');
        $this->post($signUrl, $signatureData + ['use_profile_signature' => 1, 'signature_version' => $version])
            ->assertRedirect(route('actes.show', $acte));
        $this->assertSame($version, NotarySignature::findOrFail($notary->id)->version);
        $this->delete(route('profile.signature.destroy'))->assertRedirect();
        $this->assertNull(NotarySignature::find($notary->id));
        $this->assertSame('data:image/jpeg;base64,'.base64_encode($jpeg), $acte->fresh()->signatureImage->dataUri());
        $this->post($signUrl, ['revision' => 4] + $signatureData)->assertSessionHasErrors('revision');
        $seller->update(['nom' => 'Modification après signature']);
        $case->update(['objet' => 'Objet changé']);
        $this->assertSame('Vendeur mis à jour', $acte->fresh()->sale_snapshot['sellers'][0]['name']);
        $this->assertSame('Vente de matériel fictif', $acte->fresh()->sale_snapshot['subject']);

        foreach (['fr', 'en', 'ar'] as $locale) {
            $response = $this->get(route('actes.pdf', [$acte, $locale]))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $this->assertStringContainsString('/Subtype /Image', $response->getContent());
            $this->assertSame(1, preg_match_all('/\\/Type\\s*\\/Page\\b/', $response->getContent()));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $viewData = [
                'acte' => $acte->fresh(),
                'sale' => $acte->fresh()->sale_snapshot,
                'pdfLocale' => $locale,
                'pdfText' => fn (string $value) => $value,
            ];
            $html = view('actes.sale-pdf', $viewData)->render();
            $this->assertStringContainsString(__('sale_deeds.signatures', [], $locale), $html);
            $this->assertStringNotContainsString('class="sign-line"', $html);
            $withSignature = view('actes.sale-pdf', $viewData + [
                'signatureUri' => $acte->fresh()->signatureImage->dataUri(),
            ])->render();
            $this->assertMatchesRegularExpression('/<div class="signatures">.*?<tr>(?:(?!<\/tr>).)*<td class="notary-signature">/s', $withSignature);
            $draftHtml = view('actes.sale-pdf', ['acte' => $regularDraft->fresh()] + $viewData)->render();
            $this->assertStringContainsString(__('sale_deeds.signatures', [], $locale), $draftHtml);
            $this->assertStringContainsString('class="sign-line"', $draftHtml);
        }

        $this->mock(LocalizedPdf::class, function ($mock) {
            $mock->shouldReceive('render')->once()->withArgs(fn (string $view, array $data, string $locale) =>
                $locale === 'ar'
                && $data['documentTitle'] === 'عقد تجريبي'
                && $data['documentBody'] === 'شروط البيع بالعربية'
                && $data['sale']['subject'] === 'معدات تجريبية'
                && $data['sale']['sellers'][0]['name'] === 'البائع التجريبي'
                && $data['sale']['sellers'][0]['identifier'] === 'TEST-001'
            )->andReturn('%PDF-');
        });
        $this->get(route('actes.pdf', [$regularDraft, 'ar']))->assertOk();

        $this->get(route('actes.pdf', [$acte, 'de']))->assertNotFound();
        $this->actingAs(User::role('client')->firstOrFail())
            ->get(route('actes.pdf', [$acte, 'fr']))->assertForbidden();
        $this->getJson($preview)->assertForbidden();
    }
}
