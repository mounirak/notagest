<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FichePaie extends Model
{
    protected $table = 'fiches_paie';

    protected $fillable = [
        'employe_id', 'mois', 'salaire_base', 'statut', 'date_reglement', 'reference_reglement',
    ];

    protected function casts(): array
    {
        return [
            'mois' => 'date',
            'date_reglement' => 'date',
        ];
    }

    public function employe()
    {
        return $this->belongsTo(Employe::class);
    }

    public function lignes()
    {
        return $this->hasMany(LignePaie::class);
    }

    public function totalPrimes()
    {
        return (float) $this->lignes->where('type', 'prime')->sum('montant');
    }

    public function totalRetenues()
    {
        return (float) $this->lignes->where('type', 'retenue')->sum('montant');
    }

    // net = salaire de base + primes - retenues
    public function net()
    {
        return (float) $this->salaire_base + $this->totalPrimes() - $this->totalRetenues();
    }

    // seule une fiche en brouillon peut être modifiée
    public function estModifiable()
    {
        return $this->statut == 'brouillon';
    }
}
