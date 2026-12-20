<?php

namespace App\Http\Controllers;

use App\Models\Consumable;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ConsumableController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasRole('secretaire|notaire'), 403);

        $data = $request->validate([
            'code'      => 'required|string|max:50|unique:consumables',
            'name'      => 'required|string|max:150',
            'unit'      => 'required|string|max:30',
            'stock'     => 'required|integer|min:0',
            'threshold' => 'required|integer|min:0',
        ]);

        Consumable::create($data);

        return back()->with('ok', __('messages.article_cree'));
    }

    public function update(Request $request, Consumable $consommable)
    {
        abort_unless(auth()->user()->hasRole('secretaire|notaire'), 403);

        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'unit'      => 'required|string|max:30',
            'threshold' => 'required|integer|min:0',
        ]);

        $consommable->update($data);

        return back()->with('ok', __('messages.article_maj'));
    }

    public function movement(Request $request, Consumable $consommable)
    {
        abort_unless(auth()->user()->hasRole('secretaire|notaire'), 403);

        $data = $request->validate([
            'type'     => 'required|in:entree,sortie',
            'quantity' => 'required|integer|min:1',
            'moved_at' => 'required|date',
        ]);

        // F20 : une sortie supérieure au stock est refusée
        if ($data['type'] === 'sortie' && $data['quantity'] > $consommable->stock) {
            return back()->withErrors([
                'quantity' => __('messages.stock_insuffisant', [
                    'demande' => $data['quantity'],
                    'dispo'   => $consommable->stock,
                ]),
            ]);
        }

        $consommable->stock += $data['type'] === 'entree'
            ? $data['quantity']
            : -$data['quantity'];
        $consommable->save();

        StockMovement::create([
            'consumable_id' => $consommable->id,
            'type'          => $data['type'],
            'quantity'      => $data['quantity'],
            'moved_at'      => $data['moved_at'],
            'created_by'    => auth()->id(),
        ]);

        return back()->with('ok', __('messages.mouvement_enregistre'));
    }
}