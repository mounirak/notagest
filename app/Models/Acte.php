<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Acte extends Model
{
    public const DRAFT = 'draft';
    public const VALIDATED = 'validated';
    public const SIGNED = 'signed';

    protected $fillable = ['title', 'locale', 'body'];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'validated_at' => 'datetime',
            'signed_on' => 'date',
            'sale_snapshot' => 'array',
        ];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(ActePublication::class);
    }

    public function signatureImage(): HasOne
    {
        return $this->hasOne(ActeSignatureImage::class);
    }

    public function hasSignedPdf(): bool
    {
        return $this->status === self::SIGNED && $this->signed_on !== null && $this->sale_snapshot !== null;
    }

    public function scopePublishedFor(Builder $query, int $accountId): Builder
    {
        return $query->where('status', self::SIGNED)->whereNotNull('signed_on')->whereNotNull('sale_snapshot')
            ->whereHas('publications', function (Builder $publication) use ($accountId) {
                $publication->where('user_id', $accountId)->whereExists(function ($recipient) {
                    $recipient->select('participations.id')
                        ->from('participations')
                        ->join('clients', 'clients.id', '=', 'participations.client_id')
                        ->whereColumn('participations.id', 'acte_publications.participation_id')
                        ->whereColumn('participations.dossier_id', 'actes.dossier_id')
                        ->whereColumn('clients.id', 'acte_publications.client_id')
                        ->whereColumn('clients.user_id', 'acte_publications.user_id')
                        ->where('clients.is_active', true);
                });
            });
    }
}
