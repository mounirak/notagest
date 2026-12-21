<?php

namespace App\Http\Controllers;

use App\Models\Acte;
use App\Services\SaleDeedPdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SaleDeedPdfController extends Controller
{
    public function __invoke(Acte $acte, string $locale, SaleDeedPdf $pdf): Response
    {
        Gate::authorize('view', $acte->dossier);
        abort_if($acte->sale_snapshot === null, 404);

        return $pdf->response($acte, $locale);
    }
}
