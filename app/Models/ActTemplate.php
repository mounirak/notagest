<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActTemplate extends Model
{
    protected $fillable = ['title', 'locale', 'body'];
}
