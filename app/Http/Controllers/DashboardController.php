<?php

namespace App\Http\Controllers;

// Page d'accueil différente selon le rôle
class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->hasRole('notaire')) {
            return view('dashboard.notaire');
        }

        if ($user->hasRole('secretaire')) {
            return view('dashboard.secretaire');
        }

        if ($user->hasRole('client')) {
            return redirect()->route('espace-client.index');
        }

        abort(403);
    }
}
