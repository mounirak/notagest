<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    protected $fillable = ['code', 'name', 'unit', 'stock', 'threshold'];

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeSousSeuil($q)
    {
        return $q->whereColumn('stock', '<=', 'threshold');
    }

    public function isUnderThreshold(): bool
    {
        return $this->stock < $this->threshold;
    }

    public function isAtThreshold(): bool
    {
        return $this->stock === $this->threshold;
    }

    public function isOk(): bool
    {
        return $this->stock > $this->threshold;
    }

    public function lastMovement()
    {
        return $this->movements()->latest('moved_at')->first();
    }
}