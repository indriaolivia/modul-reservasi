<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengembalian DP ke pelanggan setelah reservasi lunas dibatalkan. */
class PengembalianDana extends Model
{
    protected $table = 'pengembalian_dana';
    protected $primaryKey = 'Id_Pengembalian';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Diminta_Pada' => 'datetime', 'Selesai_Pada' => 'datetime'];

    /** Pilihan alasan pembatalan oleh pelanggan. */
    public const ALASAN_PELANGGAN = [
        'Perubahan rencana atau jadwal',
        'Salah memilih tanggal / slot',
        'Jumlah orang berubah',
        'Memilih kafe lain',
        'Kendala pribadi / darurat',
        'Lainnya',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'Id_Pembayaran', 'Id_Pembayaran');
    }

    public function tujuan(): string
    {
        return trim($this->Metode_Tujuan . ' · ' . $this->Nomor_Tujuan . ' a.n. ' . $this->Atas_Nama);
    }
}
