<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LignePaie extends Model
{
    protected $table = 'lignes_paie';

    protected $fillable = ['fiche_paie_id', 'type', 'motif', 'montant'];

    public function fichePaie()
    {
        return $this->belongsTo(FichePaie::class);
    }
}
