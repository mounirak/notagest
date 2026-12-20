<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetMovement extends Model
{
    protected $fillable = [
        'asset_id', 'old_location', 'new_location',
        'old_assignment', 'new_assignment', 'moved_at', 'created_by',
    ];

    protected $casts = ['moved_at' => 'date'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}