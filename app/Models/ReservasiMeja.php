<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Meja yang dialokasikan untuk sebuah reservasi (per tipe meja). */
class ReservasiMeja extends Model
{
    protected $table = 'reservasi_meja';
    protected $primaryKey = 'Id_Reservasi_Meja';
    public $timestamps = false;
    protected $guarded = [];

    public function tipe() { return $this->belongsTo(TipeMeja::class, 'Id_Tipe_Meja', 'Id_Tipe_Meja'); }
}
