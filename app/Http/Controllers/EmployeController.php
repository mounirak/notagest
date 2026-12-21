<?php

namespace App\Http\Controllers;

use App\Models\Employe;
use App\Models\HistoriqueSalaire;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeController extends Controller
{
    // liste des employés (filtre facultatif par statut)
    public function index(Request $request)
    {
        $statut = $request->query('statut');

        $employes = Employe::orderBy('nom')
            ->when($statut, fn ($query) => $query->where('statut', $statut))
            ->get();

        return view('employes.index', compact('employes', 'statut'));
    }

    public function create()
    {
        $employe = new Employe();
        $users = User::orderBy('name')->get();

        return view('employes.create', compact('employe', 'users'));
    }

    public function store(Request $request)
    {
        $donnees = $request->validate([
            'matricule' => 'required|string|max:20|unique:employes,matricule',
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'telephone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'poste' => 'required|string|max:100',
            'date_entree' => 'required|date',
            'type_contrat' => 'required|in:cdi,cdd,stage',
            'user_id' => 'nullable|exists:users,id|unique:employes,user_id',
            'salaire_base' => 'required|numeric|min:0',
        ]);

        $donnees['statut'] = 'actif';
        $employe = Employe::create($donnees);

        // premier salaire, valable depuis la date d'entrée
        HistoriqueSalaire::create([
            'employe_id' => $employe->id,
            'salaire_base' => $donnees['salaire_base'],
            'date_effet' => $donnees['date_entree'],
        ]);

        return redirect()->route('employes.show', $employe)
            ->with('success', __('messages.employe_cree'));
    }

    // fiche employé avec son historique salarial
    public function show(Employe $employe)
    {
        $employe->load('historiqueSalaires', 'user');

        return view('employes.show', compact('employe'));
    }

    public function edit(Employe $employe)
    {
        $users = User::orderBy('name')->get();

        return view('employes.edit', compact('employe', 'users'));
    }

    public function update(Request $request, Employe $employe)
    {
        // le statut et la date de sortie ne se modifient pas ici (voir sortie())
        $donnees = $request->validate([
            'matricule' => 'required|string|max:20|unique:employes,matricule,' . $employe->id,
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'telephone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'poste' => 'required|string|max:100',
            'date_entree' => 'required|date',
            'type_contrat' => 'required|in:cdi,cdd,stage',
            'user_id' => 'nullable|exists:users,id|unique:employes,user_id,' . $employe->id,
        ]);

        $employe->update($donnees);

        return redirect()->route('employes.show', $employe)
            ->with('success', __('messages.employe_modifie'));
    }

    // sortie d'un employé : on ne supprime jamais la fiche
    public function sortie(Request $request, Employe $employe)
    {
        $request->validate([
            'date_sortie' => 'required|date|after_or_equal:' . $employe->date_entree->format('Y-m-d'),
        ]);

        $employe->update([
            'date_sortie' => $request->date_sortie,
            'statut' => 'sorti',
        ]);

        return redirect()->route('employes.show', $employe)
            ->with('success', __('messages.employe_sorti'));
    }

    // nouveau salaire = nouvelle ligne dans l'historique
    public function ajouterSalaire(Request $request, Employe $employe)
    {
        $request->validate([
            'salaire_base' => 'required|numeric|min:0',
            'date_effet' => 'required|date',
        ]);

        HistoriqueSalaire::create([
            'employe_id' => $employe->id,
            'salaire_base' => $request->salaire_base,
            'date_effet' => $request->date_effet,
        ]);

        return redirect()->route('employes.show', $employe)
            ->with('success', __('messages.salaire_ajoute'));
    }
}
