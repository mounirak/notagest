<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'consumable_id', 'type', 'quantity', 'moved_at', 'created_by',
    ];

    protected $casts = ['moved_at' => 'date'];

    public function consumable()
    {
        return $this->belongsTo(Consumable::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}