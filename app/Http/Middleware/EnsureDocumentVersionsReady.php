<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureDocumentVersionsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('document_versions') || ! Schema::hasColumn('clients', 'user_id')) {
            return response()->view('document-requests.versions-unavailable', [], 503);
        }

        return $next($request);
    }
}
