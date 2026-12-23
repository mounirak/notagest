<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoriqueSalaire extends Model
{
    protected $table = 'historique_salaires';

    protected $fillable = ['employe_id', 'salaire_base', 'date_effet'];

    protected function casts(): array
    {
        return ['date_effet' => 'date'];
    }

    public function employe()
    {
        return $this->belongsTo(Employe::class);
    }
}
