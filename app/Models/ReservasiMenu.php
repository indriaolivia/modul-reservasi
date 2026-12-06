<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Illuminate\Database\Eloquent\Model;

class ReservasiMenu extends Model
{
    use KolomAlias;

    protected $table = 'detail_reservasi';
    protected $primaryKey = 'Id_Detail';
    public $timestamps = false;
    protected $guarded = [];

    protected const ALIAS = [
        'id'           => 'Id_Detail',
        'reservasi_id' => 'Id_Reservasi',
        'menu_kafe_id' => 'Id_Menu',
        'qty'          => 'Qty',
        'harga'        => 'Harga',
    ];

    public function menu() { return $this->belongsTo(MenuKafe::class, 'Id_Menu', 'Id_Menu'); }
}
