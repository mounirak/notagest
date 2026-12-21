<?php

namespace App\Services;

use App\Models\Acte;
use Symfony\Component\HttpFoundation\Response;

class SaleDeedPdf
{
    public function __construct(private LocalizedPdf $pdf) {}

    public function response(Acte $acte, string $locale): Response
    {
        $sale = $acte->sale_snapshot;
        $type = $sale['type'] ?? 'vente';
        $filename = 'acte-'.$type.'-'.$acte->id.'-'.$locale.'.pdf';
        $translation = $sale['translations'][$locale] ?? [];
        foreach (['subject', 'notary'] as $field) {
            $sale[$field] = $translation[$field] ?? $sale[$field];
        }
        foreach (['sellers', 'buyers', 'other_parties'] as $group) {
            foreach ($sale[$group] as $index => $party) {
                foreach (['name', 'address', 'representative', 'role'] as $field) {
                    $sale[$group][$index][$field] = $translation['parties'][$group][$index][$field] ?? $party[$field] ?? null;
                }
                $sale[$group][$index]['role'] = $translation['parties'][$group][$index]['role']
                    ?? DeedPartyRole::translate($party['role'], $locale);
            }
        }

        return response($this->pdf->render('actes.sale-pdf', [
            'acte' => $acte,
            'sale' => $sale,
            'documentTitle' => $translation['title'] ?? $acte->title,
            'documentBody' => $translation['body'] ?? $acte->body,
            'signatureUri' => $acte->hasSignedPdf() ? $acte->signatureImage?->dataUri() : null,
        ], $locale), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
