<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use KolomAlias;

    protected $table = 'pembayaran';
    protected $primaryKey = 'Id_Pembayaran';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Dibayar_Pada' => 'datetime'];

    /**
     * Status: belum_bayar | lunas | kedaluwarsa | batal
     *         | proses_refund (reservasi lunas dibatalkan, DP sedang dikembalikan)
     *         | dikembalikan (DP sudah ditransfer balik ke pelanggan)
     */
    protected const ALIAS = [
        'id'           => 'Id_Pembayaran',
        'reservasi_id' => 'Id_Reservasi',
        'metode'       => 'Metode',
        'nominal'      => 'Nominal',
        'status'       => 'Status',
        'dibayar_at'   => 'Dibayar_Pada',
    ];

    /** Nomor struk DP, mis. TENO-DP-000012. */
    public function nomorStruk(): string
    {
        return 'TENO-DP-' . str_pad((string) $this->Id_Pembayaran, 6, '0', STR_PAD_LEFT);
    }

    public function pengembalian()
    {
        return $this->hasOne(PengembalianDana::class, 'Id_Pembayaran', 'Id_Pembayaran');
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'Id_Reservasi', 'Id_Reservasi');
    }
}
