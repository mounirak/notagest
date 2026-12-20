<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Client extends Model
{
    protected $fillable = ['user_id', 'type', 'nom', 'prenom', 'cin', 'raison_sociale', 'ice', 'representant', 'telephone', 'email', 'adresse', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dossiers(): BelongsToMany
    {
        return $this->belongsToMany(Dossier::class, 'participations')->withPivot(['id', 'qualite', 'montant_du'])->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->type === 'morale' ? (string) $this->raison_sociale : trim($this->prenom.' '.$this->nom);
    }
}
