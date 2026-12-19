<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureDocumentRequestsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('document_requests')) {
            return response()->view('document-requests.unavailable', [], 503);
        }

        return $next($request);
    }
}
