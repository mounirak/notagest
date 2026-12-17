<?php
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ModuleLocaleController extends Controller {
    public function update(Request $request): RedirectResponse {
        $data = $request->validate(['locale'=>['required', Rule::in(['fr','en','ar'])]]);
        abort_unless($request->user()->is_active, 403);
        $request->user()->update(['locale' => $data['locale']]);
        $request->session()->put('notagest_module_locale', $data['locale']);
        return back();
    }
}
