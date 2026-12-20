<?php

namespace App\Http\Controllers;

use App\Models\Intervention;
use Illuminate\Http\Request;

class InterventionController extends Controller
{
    public function update(Request $request, Intervention $intervention)
    {
        abort_unless(auth()->user()->hasRole('notaire'), 403);

        $data = $request->validate([
            'provider'   => 'nullable|string|max:150',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'real_cost'  => 'nullable|numeric|min:0',
        ]);

        $intervention->update($data);

        return back()->with('ok', __('messages.intervention_maj'));
    }

    public function close(Intervention $intervention)
    {
        abort_unless(auth()->user()->hasRole('notaire'), 403);

        $intervention->update(['closed_at' => now()]);
        $intervention->incident->update(['status' => 'clos']);

        // F19 : une réparation ne rend le bien disponible qu'après contrôle
        if ($intervention->decision === 'reparation') {
            $intervention->incident->asset->update(['state' => 'disponible']);
        }

        return back()->with('ok', __('messages.intervention_cloturee'));
    }
}