<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRequest extends Model
{
    protected $fillable = ['participation_id', 'requested_by', 'title', 'instructions', 'due_on'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }
}
