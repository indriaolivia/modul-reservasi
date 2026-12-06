<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BobotKriteria extends Model
{
    protected $table = 'bobot_kriteria';
    protected $primaryKey = 'Id_Bobot';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Bobot' => 'float'];
}
