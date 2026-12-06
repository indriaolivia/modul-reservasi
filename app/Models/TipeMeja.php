<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tipe meja sebuah kafe, berlaku untuk semua slot. Mis. "Meja kecil" 2 orang × 6. */
class TipeMeja extends Model
{
    protected $table = 'tipe_meja';
    protected $primaryKey = 'Id_Tipe_Meja';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Bisa_Digabung' => 'boolean', 'Kapasitas' => 'integer', 'Jumlah' => 'integer'];

    public function kafe() { return $this->belongsTo(Kafe::class, 'Id_Kafe', 'Id_Kafe'); }

    /** "Meja besar (8 orang)" */
    public function getLabelAttribute(): string
    {
        return $this->Nama_Tipe . ' (' . $this->Kapasitas . ' orang)';
    }
}
