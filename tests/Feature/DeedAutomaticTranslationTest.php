<?php

namespace Tests\Feature;

use App\Models\Acte;
use App\Models\Dossier;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeedAutomaticTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_automatic_translation_fills_missing_draft_fields_without_sending_or_changing_identifiers(): void
    {
        $this->seed(RoleSeeder::class);
        $notary = User::role('notaire')->firstOrFail();
        $secretary = User::role('secretaire')->firstOrFail();
        $case = Dossier::create([
            'type' => 'donation', 'reference' => 'CASE-77', 'objet' => 'Objet fictif',
            'notaire_id' => $notary->id, 'ouvert_le' => today(),
        ]);
        $acte = $case->actes()->make(['title' => 'Don fictif', 'body' => "Le don concerne CIN AB123.\nSociété ICE n° 123456789.", 'locale' => 'fr']);
        $acte->created_by = $secretary->id;
        $acte->sale_snapshot = [
            'reference' => 'CASE-77', 'subject' => 'Matériel fictif',
            'sellers' => [], 'buyers' => [],
            'other_parties' => [['identifier' => 'AB123', 'address' => 'Rue du Parc']],
            'translations' => ['en' => ['title' => 'Reviewed title']],
        ];
        $acte->save();
        $url = route('actes.translation.auto', $acte);

        config(['services.libretranslate.url' => 'http://127.0.0.1:5000']);
        Http::preventStrayRequests();
        $available = false;
        Http::fake(['http://127.0.0.1:5000/translate' => function (Request $request) use (&$available) {
            if (! $available) {
                return Http::response([], 503);
            }
            foreach ($request['q'] as $segment) {
                $this->assertStringNotContainsString('AB123', $segment);
                $this->assertStringNotContainsString('123456789', $segment);
                $this->assertStringNotContainsString('CASE-77', $segment);
            }

            return Http::response(['translatedText' => array_map(fn ($segment) => $request['target'].' '.$segment, $request['q'])]);
        }]);
        $this->actingAs($secretary)->from(route('actes.show', $acte))
            ->post($url, ['revision' => 1])->assertSessionHasErrors('translation');
        $this->assertSame(1, $acte->fresh()->revision);
        $this->assertSame(['en' => ['title' => 'Reviewed title']], $acte->fresh()->sale_snapshot['translations']);

        $available = true;
        $this->post($url, ['revision' => 1])->assertRedirect(route('actes.show', $acte))->assertSessionHasNoErrors();
        $result = $acte->fresh()->sale_snapshot;
        $this->assertSame('AB123', $result['other_parties'][0]['identifier']);
        $this->assertSame('Reviewed title', $result['translations']['en']['title']);
        $this->assertSame("ar Le don concerne CIN AB123.\nar Société ICE n° 123456789.", $result['translations']['ar']['body']);
        $this->assertSame('en Rue du Parc', $result['translations']['en']['parties']['other_parties'][0]['address']);
        $this->assertArrayNotHasKey('body', $result['translations']['fr']);
        $this->assertSame('fr Rue du Parc', $result['translations']['fr']['parties']['other_parties'][0]['address']);

        $this->actingAs(User::role('client')->firstOrFail())->post($url, ['revision' => 2])->assertForbidden();
    }
}
