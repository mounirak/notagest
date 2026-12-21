<?php

namespace App\Http\Controllers;

use App\Models\Employe;
use App\Models\FichePaie;
use App\Models\LignePaie;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FichePaieController extends Controller
{
    // liste des fiches d'un mois (mois actuel par défaut)
    public function index(Request $request)
    {
        $mois = $request->query('mois', date('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $mois)) {
            $mois = date('Y-m');
        }

        $fiches = FichePaie::with('employe', 'lignes')
            ->whereDate('mois', $mois . '-01')
            ->get();

        return view('fiches-paie.index', compact('fiches', 'mois'));
    }

    public function create(Request $request)
    {
        $employes = Employe::where('statut', 'actif')->orderBy('nom')->get();
        $mois = $request->query('mois', date('Y-m'));

        return view('fiches-paie.create', compact('employes', 'mois'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'mois' => 'required|date_format:Y-m',
        ]);

        $employe = Employe::find($request->employe_id);
        $mois = Carbon::parse($request->mois . '-01'); // 1er du mois

        // NF04 : une seule fiche par employé et par mois
        $existe = FichePaie::where('employe_id', $employe->id)
            ->whereDate('mois', $mois)
            ->exists();
        if ($existe) {
            return back()->withInput()->withErrors(__('messages.fiche_existe_deja'));
        }

        // salaire de base = celui de l'historique applicable au mois (date_effet <= mois)
        $salaire = $employe->salaireA($mois);
        if ($salaire === null) {
            return back()->withInput()->withErrors(__('messages.aucun_salaire_pour_mois'));
        }

        $fiche = FichePaie::create([
            'employe_id' => $employe->id,
            'mois' => $mois,
            'salaire_base' => $salaire,
            'statut' => 'brouillon',
        ]);

        return redirect()->route('fiches-paie.show', $fiche)
            ->with('success', __('messages.fiche_creee'));
    }

    public function show(FichePaie $fichePaie)
    {
        $fichePaie->load('employe', 'lignes');

        return view('fiches-paie.show', ['fiche' => $fichePaie]);
    }

    // ajouter une prime ou une retenue
    public function ajouterLigne(Request $request, FichePaie $fichePaie)
    {
        if (! $fichePaie->estModifiable()) {
            return back()->withErrors(__('messages.fiche_non_modifiable'));
        }

        $donnees = $request->validate([
            'type' => 'required|in:prime,retenue',
            'motif' => 'required|string|max:255',
            'montant' => 'required|numeric|min:0.01',
        ]);

        $donnees['fiche_paie_id'] = $fichePaie->id;
        LignePaie::create($donnees);

        return back()->with('success', __('messages.ligne_ajoutee'));
    }

    public function supprimerLigne(FichePaie $fichePaie, LignePaie $ligne)
    {
        // la ligne doit appartenir à cette fiche, et la fiche doit être en brouillon
        if ($ligne->fiche_paie_id != $fichePaie->id || ! $fichePaie->estModifiable()) {
            return back()->withErrors(__('messages.fiche_non_modifiable'));
        }

        $ligne->delete();

        return back()->with('success', __('messages.ligne_supprimee'));
    }

    // brouillon -> validee : la fiche ne se modifie plus
    public function valider(FichePaie $fichePaie)
    {
        if ($fichePaie->statut != 'brouillon') {
            return back()->withErrors(__('messages.fiche_non_modifiable'));
        }

        $fichePaie->update(['statut' => 'validee']);

        return back()->with('success', __('messages.fiche_validee'));
    }

    // validee -> payee : on saisit la date et la référence du règlement
    public function payer(Request $request, FichePaie $fichePaie)
    {
        if ($fichePaie->statut != 'validee') {
            return back()->withErrors(__('messages.fiche_doit_etre_validee'));
        }

        $donnees = $request->validate([
            'date_reglement' => 'required|date',
            'reference_reglement' => 'required|string|max:100',
        ]);

        $donnees['statut'] = 'payee';
        $fichePaie->update($donnees);

        return back()->with('success', __('messages.fiche_payee'));
    }
}
