<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Illuminate\Database\Eloquent\Model;

class WaitingList extends Model
{
    use KolomAlias;

    protected $table = 'waiting_list';
    protected $primaryKey = 'Id_Waiting';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Tanggal' => 'date', 'Masuk_Pada' => 'datetime'];

    protected const ALIAS = [
        'id'            => 'Id_Waiting',
        'reservasi_id'  => 'Id_Reservasi',
        'kafe_id'       => 'Id_Kafe',
        'slot_waktu_id' => 'Id_Slot',
        'tanggal'       => 'Tanggal',
        'status'        => 'Status',
        'masuk_at'      => 'Masuk_Pada',
    ];

    public const AKTIF = ['menunggu', 'giliran'];

    public function reservasi() { return $this->belongsTo(Reservasi::class, 'Id_Reservasi', 'Id_Reservasi'); }
    public function slot()      { return $this->belongsTo(SlotWaktu::class, 'Id_Slot', 'Id_Slot'); }

    /** Jumlah antrean aktif yang masuk lebih dulu (FIFO). */
    public function antreanDiDepan(): int
    {
        return self::where('Id_Slot', $this->Id_Slot)
            ->whereDate('Tanggal', $this->Tanggal->toDateString())
            ->whereIn('Status', self::AKTIF)
            ->where(function ($q) {
                $q->where('Masuk_Pada', '<', $this->Masuk_Pada)
                  ->orWhere(fn ($q2) => $q2->where('Masuk_Pada', $this->Masuk_Pada)->where('Id_Waiting', '<', $this->Id_Waiting));
            })->count();
    }

    public function nomorUrut(): int
    {
        return $this->antreanDiDepan() + 1;
    }
}
