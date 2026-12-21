<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employe extends Model
{
    protected $table = 'employes';

    protected $fillable = [
        'matricule', 'nom', 'prenom', 'telephone', 'email', 'poste',
        'date_entree', 'date_sortie', 'type_contrat', 'statut', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_entree' => 'date',
            'date_sortie' => 'date',
        ];
    }

    // compte utilisateur (facultatif)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // historique des salaires, du plus récent au plus ancien
    public function historiqueSalaires()
    {
        return $this->hasMany(HistoriqueSalaire::class)->orderByDesc('date_effet');
    }

    public function absences()
    {
        return $this->hasMany(Absence::class);
    }

    public function fichesPaie()
    {
        return $this->hasMany(FichePaie::class);
    }

    // salaire applicable à une date (aujourd'hui par défaut)
    public function salaireA($date = null)
    {
        $date = $date ?? now();

        $ligne = $this->hasMany(HistoriqueSalaire::class)
            ->whereDate('date_effet', '<=', $date)
            ->orderByDesc('date_effet')
            ->first();

        return $ligne ? $ligne->salaire_base : null;
    }

    public function nomComplet()
    {
        return $this->prenom . ' ' . $this->nom;
    }
}
