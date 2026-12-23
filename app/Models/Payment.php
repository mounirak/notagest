<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'reference',
        'participation_id',
        'montant',
        'date_paiement',
        'mode_paiement',
        'statut',
        'motif_annulation',
        'annule_par',
        'annule_le',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date_paiement' => 'date',
            'annule_le' => 'datetime',
        ];
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function annulateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annule_par');
    }
}
