<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotarySignature extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $hidden = ['jpeg_base64'];

    public function dataUri(): string
    {
        return 'data:image/jpeg;base64,'.$this->jpeg_base64;
    }
}
