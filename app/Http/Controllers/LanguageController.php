<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// F12 : changer la langue (FR, EN, AR)
class LanguageController extends Controller
{
    public function change($langue)
    {
        if (! in_array($langue, ['fr', 'en', 'ar'])) {
            abort(404);
        }

        session(['locale' => $langue]);

        // si l'utilisateur est connecté, on garde la langue dans son profil
        if (auth()->check()) {
            $user = auth()->user();
            $user->locale = $langue;
            $user->save();
        }

        return back(); // on reste sur la même page
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(['fr', 'en', 'ar'])]]);
        abort_unless($request->user()->is_active, 403);
        $request->user()->update(['locale' => $data['locale']]);
        $request->session()->put('locale', $data['locale']);

        return back();
    }
}
