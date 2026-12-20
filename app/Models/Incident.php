<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    protected $fillable = [
        'reference', 'asset_id', 'description', 'incident_date',
        'photo_path', 'status', 'reported_by',
    ];

    protected $casts = ['incident_date' => 'date'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function interventions()
    {
        return $this->hasMany(Intervention::class);
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function scopeOuvert($q)
    {
        return $q->where('status', 'ouvert');
    }

    public function scopeClos($q)
    {
        return $q->where('status', 'clos');
    }

    public static function nextReference(): string
    {
        $year = now()->year;
        $last = static::where('reference', 'like', "INC-$year-%")
            ->orderByDesc('id')->first();
        $n = $last ? ((int) substr($last->reference, -3)) + 1 : 1;
        return sprintf('INC-%d-%03d', $year, $n);
    }
}