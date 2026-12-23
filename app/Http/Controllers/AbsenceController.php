<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Employe;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AbsenceController extends Controller
{
    public function index(Request $request)
    {
        // 1. toutes les demandes (filtre facultatif par décision)
        $decision = $request->query('decision');

        $absences = Absence::with('employe')
            ->when($decision, fn ($query) => $query->where('decision', $decision))
            ->orderByDesc('date_debut')
            ->get();

        // 2. absences accordées du mois choisi (mois actuel par défaut)
        $mois = $request->query('mois', date('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $mois)) {
            $mois = date('Y-m'); // valeur invalide : on revient au mois actuel
        }
        $debutMois = Carbon::parse($mois . '-01')->startOfMonth();
        $finMois = $debutMois->copy()->endOfMonth();

        // une absence touche le mois si elle commence avant la fin du mois
        // et finit après le début du mois
        $absencesDuMois = Absence::with('employe')
            ->where('decision', 'accorde')
            ->whereDate('date_debut', '<=', $finMois)
            ->whereDate('date_fin', '>=', $debutMois)
            ->orderBy('date_debut')
            ->get();

        return view('absences.index', compact('absences', 'decision', 'mois', 'absencesDuMois'));
    }

    public function create()
    {
        $employes = Employe::where('statut', 'actif')->orderBy('nom')->get();

        return view('absences.create', compact('employes'));
    }

    public function store(Request $request)
    {
        $donnees = $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'type' => 'required|in:conge,maladie,absence',
            'motif' => 'nullable|string|max:255',
        ]);

        // une nouvelle demande attend toujours la décision du notaire
        $donnees['decision'] = 'en_attente';
        Absence::create($donnees);

        return redirect()->route('absences.index')
            ->with('success', __('messages.absence_ajoutee'));
    }

    public function accorder(Absence $absence)
    {
        if ($absence->decision != 'en_attente') {
            return back()->withErrors(__('messages.absence_deja_decidee'));
        }

        // règle : pas deux absences accordées qui se chevauchent pour le même employé
        $chevauchement = Absence::where('employe_id', $absence->employe_id)
            ->where('decision', 'accorde')
            ->where('id', '!=', $absence->id)
            ->whereDate('date_debut', '<=', $absence->date_fin)
            ->whereDate('date_fin', '>=', $absence->date_debut)
            ->exists();

        if ($chevauchement) {
            return back()->withErrors(__('messages.absence_chevauchement'));
        }

        $absence->update(['decision' => 'accorde']);

        return back()->with('success', __('messages.absence_accordee'));
    }

    public function refuser(Absence $absence)
    {
        if ($absence->decision != 'en_attente') {
            return back()->withErrors(__('messages.absence_deja_decidee'));
        }

        $absence->update(['decision' => 'refuse']);

        return back()->with('success', __('messages.absence_refusee'));
    }
}
