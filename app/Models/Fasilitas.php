<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fasilitas extends Model
{
    protected $table = 'fasilitas';
    protected $primaryKey = 'Id_Fasilitas';
    public $timestamps = false;
    protected $guarded = [];
}
