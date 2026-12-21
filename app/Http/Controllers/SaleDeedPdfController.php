<?php

namespace App\Http\Controllers;

use App\Models\Acte;
use App\Services\LocalizedPdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SaleDeedPdfController extends Controller
{
    public function __invoke(Acte $acte, string $locale, LocalizedPdf $pdf): Response
    {
        Gate::authorize('view', $acte->dossier);
        abort_if($acte->sale_snapshot === null, 404);

        $filename = 'acte-de-vente-'.$acte->id.'-'.$locale.'.pdf';
        $sale = $acte->sale_snapshot;
        $translation = $sale['translations'][$locale] ?? [];
        foreach (['subject', 'notary'] as $field) {
            $sale[$field] = $translation[$field] ?? $sale[$field];
        }
        foreach (['sellers', 'buyers', 'other_parties'] as $group) {
            foreach ($sale[$group] as $index => $party) {
                foreach (['name', 'address', 'representative', 'role'] as $field) {
                    $sale[$group][$index][$field] = $translation['parties'][$group][$index][$field] ?? $party[$field] ?? null;
                }
            }
        }

        return response($pdf->render('actes.sale-pdf', [
            'acte' => $acte,
            'sale' => $sale,
            'documentTitle' => $translation['title'] ?? $acte->title,
            'documentBody' => $translation['body'] ?? $acte->body,
        ], $locale), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
