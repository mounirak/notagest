<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
