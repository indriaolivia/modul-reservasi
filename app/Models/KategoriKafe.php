<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriKafe extends Model
{
    protected $table = 'kategori_kafe';
    protected $primaryKey = 'Id_Kategori_Kafe';
    public $timestamps = false;
    protected $guarded = [];

    public function kafe()
    {
        return $this->hasMany(Kafe::class, 'Id_Kategori_Kafe', 'Id_Kategori_Kafe');
    }
}
