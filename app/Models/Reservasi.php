<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Illuminate\Database\Eloquent\Model;

class Reservasi extends Model
{
    use KolomAlias;

    protected $table = 'reservasi';
    protected $primaryKey = 'Id_Reservasi';
    protected $guarded = [];
    protected $casts = ['Tanggal' => 'date', 'Batas_Bayar' => 'datetime'];

    const CREATED_AT = 'Dibuat_Pada';
    const UPDATED_AT = 'Diperbarui_Pada';

    protected const ALIAS = [
        'id'            => 'Id_Reservasi',
        'user_id'       => 'Id_User',
        'kafe_id'       => 'Id_Kafe',
        'slot_waktu_id' => 'Id_Slot',
        'tanggal'       => 'Tanggal',
        'jumlah_orang'  => 'Jumlah_Orang',
        'total_pesanan' => 'Total_Pesanan',
        'dp'            => 'DP',
        'status'        => 'Status',
        'batas_bayar'   => 'Batas_Bayar',
        'alasan_batal'  => 'Alasan_Batal',
        'created_at'    => 'Dibuat_Pada',
        'updated_at'    => 'Diperbarui_Pada',
    ];

    /**
     * Status yang memakai kapasitas meja (sudah disetujui pemilik).
     * Reservasi "menunggu" belum memakai meja karena masih diverifikasi.
     */
    public const AKTIF = ['disetujui', 'terkonfirmasi'];

    /** Status yang menghitung meja terpakai: aktif + sudah hadir di hari itu. */
    public const MEMAKAI_MEJA = ['disetujui', 'terkonfirmasi', 'selesai'];

    /** Reservasi yang masih berjalan milik pelanggan (dipakai untuk cegah reservasi ganda). */
    public const BERJALAN = ['menunggu', 'waiting_list', 'disetujui', 'terkonfirmasi'];

    public function user()        { return $this->belongsTo(User::class, 'Id_User', 'Id_User'); }
    public function kafe()        { return $this->belongsTo(Kafe::class, 'Id_Kafe', 'Id_Kafe')->withTrashed(); }
    public function slot()        { return $this->belongsTo(SlotWaktu::class, 'Id_Slot', 'Id_Slot'); }
    public function items()       { return $this->hasMany(ReservasiMenu::class, 'Id_Reservasi', 'Id_Reservasi'); }
    public function waitingList() { return $this->hasOne(WaitingList::class, 'Id_Reservasi', 'Id_Reservasi'); }
    public function pembayaran()  { return $this->hasOne(Pembayaran::class, 'Id_Reservasi', 'Id_Reservasi'); }

    /** Meja yang dialokasikan (diisi saat disetujui / naik giliran waiting list). */
    public function meja() { return $this->hasMany(ReservasiMeja::class, 'Id_Reservasi', 'Id_Reservasi'); }

    /** "1 Meja besar + 1 Meja kecil", atau null jika belum dialokasikan. */
    public function labelMeja(): ?string
    {
        $this->loadMissing('meja.tipe');
        return $this->meja->isEmpty() ? null
            : $this->meja->map(fn ($m) => $m->Jumlah . ' ' . ($m->tipe->Nama_Tipe ?? 'meja'))->implode(' + ');
    }

    /** Total meja yang dialokasikan. */
    public function jumlahMeja(): int
    {
        $this->loadMissing('meja');
        return (int) $this->meja->sum('Jumlah');
    }

    /** Simpan alokasi meja hasil AlokasiMeja::rencanakan() (menimpa alokasi lama). */
    public function simpanMeja(array $rencana): void
    {
        $this->meja()->delete();
        foreach ($rencana['meja'] as $idTipe => $jumlah) {
            $this->meja()->create(['Id_Tipe_Meja' => $idTipe, 'Jumlah' => $jumlah]);
        }
        $this->unsetRelation('meja');
    }

    /** Waktu mulai slot reservasi (tanggal + jam mulai slot). */
    public function mulaiPada(): \Carbon\Carbon
    {
        return $this->slot->mulaiPada($this->Tanggal->toDateString());
    }

    /**
     * Pemilik membatalkan reservasi yang sudah disetujui / DP lunas
     * (mis. kafe tutup mendadak), selama slot belum dimulai. DP dikembalikan penuh.
     */
    public function bolehDibatalkanPemilik(): bool
    {
        return in_array($this->Status, self::AKTIF) && now()->lt($this->mulaiPada());
    }

    /**
     * Belum disetujui (menunggu / waiting list): boleh dibatalkan kapan saja.
     * Sudah disetujui / DP lunas: maksimal H-1 sebelum tanggal reservasi.
     */
    public function bolehDibatalkan(): bool
    {
        if (in_array($this->Status, ['menunggu', 'waiting_list'])) {
            return true;
        }
        if (in_array($this->Status, self::AKTIF)) {
            return $this->Tanggal->startOfDay()->gt(now()->startOfDay());
        }
        return false; // dibatalkan, ditolak, selesai, tidak_datang
    }

    /** Pemilik bisa menandai hadir / tidak datang mulai hari H untuk reservasi yang DP-nya lunas. */
    public function bolehDitandaiKehadiran(): bool
    {
        return $this->Status === 'terkonfirmasi' && ! $this->Tanggal->startOfDay()->isFuture();
    }

    /** Kode reservasi untuk ditampilkan, mis. RSV-000020. */
    public function kode(): string
    {
        return 'RSV-' . str_pad((string) $this->Id_Reservasi, 6, '0', STR_PAD_LEFT);
    }

    /** Nomor bukti pembatalan, mis. TENO-BTL-000020. */
    public function nomorBuktiBatal(): string
    {
        return 'TENO-BTL-' . str_pad((string) $this->Id_Reservasi, 6, '0', STR_PAD_LEFT);
    }

    /** Pihak yang membatalkan, dibaca dari awalan Alasan_Batal: Pelanggan | Kafe | Sistem. */
    public function dibatalkanOleh(): string
    {
        $a = (string) $this->Alasan_Batal;
        return match (true) {
            str_starts_with($a, 'Dibatalkan pelanggan'), str_starts_with($a, 'Dibatalkan oleh pelanggan') => 'Pelanggan',
            str_starts_with($a, 'Dibatalkan oleh kafe'), str_starts_with($a, 'Dikeluarkan dari waiting list') => 'Kafe',
            default => 'Sistem (otomatis)',
        };
    }

    /** Alasan batal tanpa awalan "Dibatalkan pelanggan: " / "Dibatalkan oleh kafe: ". */
    public function alasanBatalSingkat(): string
    {
        return preg_replace('/^Dibatalkan (pelanggan|oleh kafe): /', '', (string) $this->Alasan_Batal);
    }

    public function bolehBayar(): bool
    {
        return $this->Status === 'disetujui' && $this->Batas_Bayar && $this->Batas_Bayar->isFuture();
    }
}
