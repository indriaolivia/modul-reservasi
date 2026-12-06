<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Services\AlokasiMeja;
use Illuminate\Support\Facades\DB;

class SlotWaktu extends Model
{
    use KolomAlias;

    protected $table = 'slot_waktu';
    protected $primaryKey = 'Id_Slot';
    public $timestamps = false;
    protected $guarded = [];

    protected const ALIAS = [
        'id'          => 'Id_Slot',
        'kafe_id'     => 'Id_Kafe',
        'mulai'       => 'Jam_Mulai',
        'selesai'     => 'Jam_Selesai',
        'jumlah_meja' => 'Jumlah_Meja',
    ];

    public function kafe() { return $this->belongsTo(Kafe::class, 'Id_Kafe', 'Id_Kafe'); }

    public function getLabelAttribute(): string
    {
        $f = fn ($t) => str_replace(':', '.', substr($t, 0, 5));
        return $f($this->Jam_Mulai) . '-' . $f($this->Jam_Selesai);
    }

    /** Waktu mulai slot pada tanggal tertentu. */
    public function mulaiPada(string $tanggal): Carbon
    {
        return Carbon::parse($tanggal . ' ' . $this->Jam_Mulai);
    }

    /**
     * Tipe meja kafe beserta sisa mejanya pada slot & tanggal ini.
     * Terpakai = meja yang dialokasikan ke reservasi yang sudah disetujui / lunas / hadir,
     * ditambah antrean waiting list berstatus "giliran" (meja ditahan untuknya).
     *
     * @return \Illuminate\Support\Collection<TipeMeja> dengan atribut tambahan "sisa"
     */
    public function ketersediaan(string $tanggal, ?int $kecualiReservasi = null)
    {
        $terpakai = DB::table('reservasi_meja')
            ->join('reservasi', 'reservasi.Id_Reservasi', '=', 'reservasi_meja.Id_Reservasi')
            ->leftJoin('waiting_list', 'waiting_list.Id_Reservasi', '=', 'reservasi.Id_Reservasi')
            ->where('reservasi.Id_Slot', $this->Id_Slot)
            ->whereDate('reservasi.Tanggal', $tanggal)
            ->when($kecualiReservasi, fn ($q) => $q->where('reservasi.Id_Reservasi', '!=', $kecualiReservasi))
            ->where(fn ($q) => $q->whereIn('reservasi.Status', Reservasi::MEMAKAI_MEJA)
                ->orWhere('waiting_list.Status', 'giliran'))
            ->groupBy('reservasi_meja.Id_Tipe_Meja')
            ->selectRaw('reservasi_meja.Id_Tipe_Meja AS tipe, SUM(reservasi_meja.Jumlah) AS terpakai')
            ->pluck('terpakai', 'tipe');

        return TipeMeja::where('Id_Kafe', $this->Id_Kafe)->orderBy('Kapasitas')->get()
            ->each(fn ($t) => $t->sisa = max(0, $t->Jumlah - (int) ($terpakai[$t->Id_Tipe_Meja] ?? 0)));
    }

    /** Bentuk array untuk AlokasiMeja (pakai "sisa" atau, jika $kosong, jumlah meja penuh). */
    public static function untukAlokasi($tipe, bool $kosong = false): array
    {
        return $tipe->map(fn ($t) => [
            'id' => $t->Id_Tipe_Meja, 'nama' => $t->Nama_Tipe, 'kapasitas' => $t->Kapasitas,
            'sisa' => $kosong ? $t->Jumlah : $t->sisa, 'gabung' => $t->Bisa_Digabung,
        ])->values()->all();
    }

    /** Rencana meja untuk rombongan dari meja yang masih tersisa; null jika tidak ada yang cocok. */
    public function rencanaMeja(string $tanggal, int $orang, ?int $kecualiReservasi = null): ?array
    {
        return AlokasiMeja::rencanakan(self::untukAlokasi($this->ketersediaan($tanggal, $kecualiReservasi)), $orang);
    }

    /** Total sisa meja (semua tipe) pada tanggal tertentu. */
    public function sisa(string $tanggal): int
    {
        return (int) $this->ketersediaan($tanggal)->sum('sisa');
    }

    /**
     * Isi atribut tampilan untuk halaman reservasi / detail kafe:
     * sisa_meja, maks_orang (rombongan terbesar yang masih muat), meja_json (untuk pratinjau JS).
     */
    public function siapkanTampilan(string $tanggal): static
    {
        $tipe = $this->ketersediaan($tanggal);
        $this->sisa_meja  = (int) $tipe->sum('sisa');
        $this->maks_orang = AlokasiMeja::maksOrang(self::untukAlokasi($tipe));
        $this->meja_json  = self::untukAlokasi($tipe);
        return $this;
    }
}
