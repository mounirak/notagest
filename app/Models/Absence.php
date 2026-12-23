<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    protected $fillable = ['employe_id', 'date_debut', 'date_fin', 'type', 'decision', 'motif'];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    public function employe()
    {
        return $this->belongsTo(Employe::class);
    }

    // nombre de jours, début et fin compris
    public function nombreJours()
    {
        return $this->date_debut->diffInDays($this->date_fin) + 1;
    }
}
