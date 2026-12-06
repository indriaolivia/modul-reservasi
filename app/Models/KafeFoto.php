<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KafeFoto extends Model
{
    protected $table = 'kafe_foto';
    protected $primaryKey = 'Id_Foto';
    public $timestamps = false;
    protected $guarded = [];
}
