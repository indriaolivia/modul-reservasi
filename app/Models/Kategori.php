<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kategori MENU (Kopi, Non-Kopi, Makanan Berat, dst). */
class Kategori extends Model
{
    protected $table = 'kategori';
    protected $primaryKey = 'Id_Kategori';
    public $timestamps = false;
    protected $guarded = [];
}
