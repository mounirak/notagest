<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dossier extends Model
{
    public const TYPES = ['vente', 'donation', 'succession', 'constitution', 'procuration'];

    public const STATUTS = ['ouvert', 'en_cours', 'signe', 'archive'];

    protected $fillable = ['reference', 'type', 'objet', 'statut', 'ouvert_le', 'notaire_id'];

    protected function casts(): array
    {
        return ['ouvert_le' => 'date'];
    }

    public function notaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notaire_id');
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'participations')->withPivot(['id', 'qualite', 'montant_du'])->withTimestamps();
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    public function actes(): HasMany
    {
        return $this->hasMany(Acte::class);
    }
}
