<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KetersediaanMeja extends Model
{
    protected $table = 'ketersediaan_meja';
    protected $primaryKey = 'Id_Ketersediaan';
    public $timestamps = false;
    protected $guarded = [];

    public function rasio(): float
    {
        return $this->Total_Meja > 0 ? min(1, $this->Meja_Tersedia / $this->Total_Meja) : 0.0;
    }
}
