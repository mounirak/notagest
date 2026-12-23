<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequest extends Model
{
    public const PENDING = 'pending';
    public const SUBMITTED = 'submitted';
    public const ACCEPTED = 'accepted';
    public const REJECTED = 'rejected';

    protected $fillable = ['participation_id', 'requested_by', 'title', 'instructions', 'due_on', 'status'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    public function allowsUpload(): bool
    {
        return in_array($this->status, [self::PENDING, self::REJECTED], true);
    }

    public function scopeForClientAccount(Builder $query, int $userId): Builder
    {
        return $query->whereExists(function ($party) use ($userId) {
            $party->select('participations.id')
                ->from('participations')
                ->join('clients', 'clients.id', '=', 'participations.client_id')
                ->whereColumn('participations.id', 'document_requests.participation_id')
                ->where('clients.user_id', $userId)
                ->where('clients.is_active', true);
        });
    }
}
