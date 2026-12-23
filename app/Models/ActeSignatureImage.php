<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActeSignatureImage extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'acte_id';

    public $incrementing = false;

    protected $fillable = ['jpeg_base64'];

    protected $hidden = ['jpeg_base64'];

    public function dataUri(): string
    {
        return 'data:image/jpeg;base64,'.$this->jpeg_base64;
    }
}
