<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CompteController extends Controller
{
    // liste des comptes
    public function index()
    {
        $comptes = User::with('roles')->orderBy('name')->get();

        return view('comptes.index', compact('comptes'));
    }

    public function create()
    {
        // fiches clients qui n'ont pas encore de compte
        $clients = Client::whereNull('user_id')->get();

        return view('comptes.create', compact('clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:notaire,secretaire,client',
            'locale' => 'required|in:fr,en,ar',
            'client_id' => 'nullable|exists:clients,id',
        ]);

        // mot de passe aléatoire : la personne choisira le sien avec le lien reçu
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Str::random(16),
            'locale' => $request->locale,
            'is_active' => true,
        ]);
        $user->assignRole($request->role);

        // compte client : on le lie à sa fiche client
        if ($request->role == 'client' && $request->client_id) {
            Client::where('id', $request->client_id)->update(['user_id' => $user->id]);
        }

        // invitation : lien "mot de passe oublié" de Breeze (en local : storage/logs/laravel.log)
        Password::sendResetLink(['email' => $user->email]);

        return redirect()->route('comptes.index')
            ->with('success', __('messages.compte_cree'));
    }

    // activer / désactiver un compte
    public function changerEtat(User $user)
    {
        // le notaire ne peut pas se désactiver lui-même
        if ($user->id == auth()->id()) {
            return back()->withErrors(__('messages.pas_soi_meme'));
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', __('messages.compte_modifie'));
    }
}
