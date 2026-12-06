<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HasilRekomendasi extends Model
{
    protected $table = 'hasil_rekomendasi';
    protected $primaryKey = 'Id_Hasil';
    public $timestamps = false;
    protected $guarded = [];
}
