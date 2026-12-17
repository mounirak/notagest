<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

// F12 : appliquer la langue choisie sur chaque page
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // 1) langue du profil si connecté, 2) sinon langue en session, 3) sinon français
        if (auth()->check()) {
            $langue = auth()->user()->locale;
        } else {
            $langue = session('locale', 'fr');
        }

        App::setLocale($langue);

        return $next($request);
    }
}
