<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Intervention extends Model
{
    protected $fillable = [
        'incident_id', 'decision', 'provider',
        'start_date', 'end_date', 'real_cost', 'closed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'closed_at' => 'date',
        'real_cost' => 'decimal:2',
    ];

    public function incident()
    {
        return $this->belongsTo(Incident::class);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }
}