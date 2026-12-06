<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreferensiPengguna extends Model
{
    protected $table = 'preferensi_pengguna';
    protected $primaryKey = 'Id_Preferensi';
    public $timestamps = false;
    protected $guarded = [];

    public function fasilitas()
    {
        return $this->belongsToMany(Fasilitas::class, 'preferensi_fasilitas', 'Id_Preferensi', 'Id_Fasilitas');
    }

    public function hasil()
    {
        return $this->hasMany(HasilRekomendasi::class, 'Id_Preferensi', 'Id_Preferensi')->orderBy('Peringkat');
    }
}
