<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuKafe extends Model
{
    protected $table = 'menu_kafe';
    protected $primaryKey = 'Id_Menu';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Harga' => 'float', 'Menu_Andalan' => 'boolean'];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'Id_Kategori', 'Id_Kategori');
    }
}
