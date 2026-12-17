<?php

namespace App\Http\Controllers;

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
}
