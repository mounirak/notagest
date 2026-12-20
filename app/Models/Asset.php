<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $fillable = [
        'inventory_code', 'category', 'designation', 'location', 'assignment',
        'acquisition_date', 'cost', 'state', 'replaced_by_id', 'assigned_to_id',
    ];

    protected $casts = [
        'acquisition_date' => 'date',
        'cost' => 'decimal:2',
    ];

    public function movements()
    {
        return $this->hasMany(AssetMovement::class);
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class);
    }

    public function replacedBy()
    {
        return $this->belongsTo(Asset::class, 'replaced_by_id');
    }

    public function scopeDisponible($q)
    {
        return $q->where('state', 'disponible');
    }

    public function scopeIndisponible($q)
    {
        return $q->where('state', '!=', 'disponible');
    }

    public function isDisponible(): bool
    {
        return $this->state === 'disponible';
    }
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }
}