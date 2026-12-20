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

        return response($pdf->render('actes.sale-pdf', ['acte' => $acte, 'sale' => $acte->sale_snapshot], $locale), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
