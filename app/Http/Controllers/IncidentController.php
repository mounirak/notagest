<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Incident;
use App\Models\Intervention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IncidentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'      => 'required|exists:assets,id',
            'description'   => 'required|string',
            'incident_date' => 'required|date',
            'photo'         => 'nullable|image|max:5120',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            // NF01 : stockage hors du répertoire public
            $photoPath = $request->file('photo')->store('incidents', 'local');
        }

        $asset = Asset::findOrFail($data['asset_id']);

        Incident::create([
            'reference'     => Incident::nextReference(),
            'asset_id'      => $asset->id,
            'description'   => $data['description'],
            'incident_date' => $data['incident_date'],
            'photo_path'    => $photoPath,
            'status'        => 'ouvert',
            'reported_by'   => auth()->id(),
        ]);

        // F18 : le bien devient indisponible
        $asset->update(['state' => 'en_panne']);

        return back()->with('ok', __('messages.incident_declare_ok'));
    }

    public function decide(Request $request, Incident $incident)
    {
        abort_unless(auth()->user()->hasRole('notaire'), 403);

        $data = $request->validate([
            'decision' => 'required|in:reparation,remplacement,rebut',
        ]);

        $asset = $incident->asset;

        if ($data['decision'] === 'reparation') {
            Intervention::create([
                'incident_id' => $incident->id,
                'decision'    => 'reparation',
            ]);
            $asset->update(['state' => 'en_reparation']);
        } elseif ($data['decision'] === 'remplacement') {
            // F19 : nouveau code lié à l'ancien
            $newAsset = Asset::create([
                'inventory_code'   => $asset->inventory_code . '-R',
                'category'         => $asset->category,
                'designation'      => $asset->designation . ' (remplacement)',
                'location'         => $asset->location,
                'assignment'       => $asset->assignment,
                'acquisition_date' => now(),
                'cost'             => $asset->cost,
                'state'            => 'disponible',
            ]);
            $asset->update([
                'state'          => 'reforme',
                'replaced_by_id' => $newAsset->id,
            ]);
            Intervention::create([
                'incident_id' => $incident->id,
                'decision'    => 'remplacement',
            ]);
            $incident->update(['status' => 'clos']);
        } else { // rebut
            $asset->update(['state' => 'reforme']);
            Intervention::create([
                'incident_id' => $incident->id,
                'decision'    => 'rebut',
            ]);
            $incident->update(['status' => 'clos']);
        }

        return back()->with('ok', __('messages.decision_enregistree'));
    }

    public function photo(Incident $incident)
    {
        // Route protégée : tout utilisateur authentifié (secrétaire/notaire)
        abort_unless(auth()->check(), 403);
        abort_unless(
            $incident->photo_path && Storage::disk('local')->exists($incident->photo_path),
            404
        );

        return Storage::disk('local')->response($incident->photo_path);
    }
}