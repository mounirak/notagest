<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// NF02 : un compte désactivé est déconnecté dès la page suivante
class CheckActive
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && ! auth()->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/login')->with('error', __('messages.compte_desactive'));
        }

        return $next($request);
    }
}
