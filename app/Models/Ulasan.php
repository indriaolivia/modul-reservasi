<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ulasan extends Model
{
    protected $table = 'ulasan';
    protected $primaryKey = 'Id_Ulasan';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Rating' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class, 'Id_User', 'Id_User');
    }
}
