<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Consumable;
use App\Models\Incident;
use App\Models\Intervention;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'inventaire');

        $assets = Asset::with('assignedTo')
                    ->when($request->filled('category'), fn($q) => $q->where('category', $request->category))
                    ->when($request->filled('state'), fn($q) => $q->where('state', $request->state))
                    ->when($request->filled('location'), fn($q) => $q->where('location', 'like', '%' . $request->location . '%'))
                    ->orderBy('inventory_code')
                    ->get();

        return view('equipements.index', [
            'tab'              => $tab,
            'assets'           => $assets,
            'incidentsOuverts' => Incident::ouvert()->with(['asset', 'reporter', 'interventions'])->latest()->get(),
            'incidentsAll'     => Incident::with(['asset', 'reporter', 'interventions'])->latest()->get(),
            'interventions'    => Intervention::with('incident.asset')->latest()->take(10)->get(),
            'consommables'     => Consumable::orderBy('code')->get(),
        ]);
    }

    public function create()
    {
        return view('equipements.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_code'   => 'required|string|max:50|unique:assets',
            'category'         => 'required|string|max:100',
            'designation'      => 'required|string|max:150',
            'location'         => 'nullable|string|max:100',
            'acquisition_date' => 'nullable|date',
            'cost'             => 'nullable|numeric|min:0',
            'state'            => 'required|in:disponible,en_panne,en_reparation,reforme',
            'assigned_to_id'   => 'nullable|exists:users,id',
        ]);

        // On ne prend pas "assignment" du formulaire : il est déduit de la personne choisie
        $data['assignment'] = !empty($data['assigned_to_id'])
            ? \App\Models\User::find($data['assigned_to_id'])->name
            : null;

        Asset::create($data);

        return redirect()->route('equipements.index')
            ->with('ok', __('messages.bien_cree'));
    }

    public function show(Asset $equipement)
    {
        $equipement->load(['movements.author', 'incidents.interventions', 'replacedBy', 'assignedTo']);
        

        return view('equipements.show', ['asset' => $equipement]);
    }

    public function edit(Asset $equipement)
    {
        return view('equipements.edit', ['asset' => $equipement]);
    }

    public function update(Request $request, Asset $equipement)
    {
        $data = $request->validate([
            'designation'    => 'required|string|max:150',
            'category'       => 'required|string|max:100',
            'cost'           => 'nullable|numeric|min:0',
            'state'          => 'required|in:disponible,en_panne,en_reparation,reforme',
            'assigned_to_id' => 'nullable|exists:users,id',
        ]);

        $data['assignment'] = !empty($data['assigned_to_id'])
            ? \App\Models\User::find($data['assigned_to_id'])->name
            : null;

        $equipement->update($data);

        return back()->with('ok', __('messages.bien_modifie'));
    }

    public function destroy(Asset $equipement)
    {
        $equipement->delete();

        return redirect()->route('equipements.index');
    }

    public function move(Request $request, Asset $equipement)
    {
        $data = $request->validate([
            'new_location'   => 'nullable|string|max:100',
            'new_assignment' => 'nullable|string|max:100',
            'assigned_to_id' => 'nullable|exists:users,id',
            'moved_at'       => 'required|date',
        ]);

        // Règle §6.2 : un bien en panne / réparation / réformé ne peut pas être réaffecté
        if (!$equipement->isDisponible()) {
            return back()->withErrors(['state' => __('messages.bien_indisponible')]);
        }

        // Le nom affiché vient de la personne choisie (ou de la saisie libre si fournie)
        $newAssignment = $data['new_assignment'] ?? null;
        if (!empty($data['assigned_to_id'])) {
            $newAssignment = \App\Models\User::find($data['assigned_to_id'])->name;
        }

        AssetMovement::create([
            'asset_id'       => $equipement->id,
            'old_location'   => $equipement->location,
            'new_location'   => $data['new_location'] ?? $equipement->location,
            'old_assignment' => $equipement->assignment,
            'new_assignment' => $newAssignment,
            'moved_at'       => $data['moved_at'],
            'created_by'     => auth()->id(),
        ]);

        $equipement->update([
            'location'       => $data['new_location']   ?? $equipement->location,
            'assignment'     => $newAssignment ?? $equipement->assignment,
            'assigned_to_id' => $data['assigned_to_id'] ?? null,
        ]);

        return back()->with('ok', __('messages.bien_deplace'));
    }
}