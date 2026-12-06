<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorit extends Model
{
    protected $table = 'favorit';
    protected $primaryKey = 'Id_Favorit';
    public $timestamps = false;
    protected $guarded = [];

    public function kafe()
    {
        return $this->belongsTo(Kafe::class, 'Id_Kafe', 'Id_Kafe');
    }
}
