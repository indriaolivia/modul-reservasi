<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanKunjungan extends Model
{
    protected $table = 'tujuan_kunjungan';
    protected $primaryKey = 'Id_Tujuan';
    public $timestamps = false;
    protected $guarded = [];

    public function bobot()
    {
        return $this->hasMany(BobotKriteria::class, 'Id_Tujuan', 'Id_Tujuan');
    }
}
