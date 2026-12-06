<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kafe extends Model
{
    use SoftDeletes;

    protected $table = 'kafe';
    protected $primaryKey = 'Id_Kafe';
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'Rating_Kafe' => 'float',
        'Harga_Min'   => 'integer',
        'Harga_Maks'  => 'integer',
    ];

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /* ---------- scope ---------- */

    /** Hanya kafe yang sudah diverifikasi dan belum dihapus. */
    public function scopeAktif($q)
    {
        return $q->where('Status_Validasi', 'Terverifikasi');
    }

    /* ---------- relasi ---------- */

    public function kategori()
    {
        return $this->belongsTo(KategoriKafe::class, 'Id_Kategori_Kafe', 'Id_Kategori_Kafe');
    }

    public function fasilitas()
    {
        return $this->belongsToMany(Fasilitas::class, 'kafe_fasilitas', 'Id_Kafe', 'Id_Fasilitas');
    }

    public function tujuan()
    {
        return $this->belongsToMany(TujuanKunjungan::class, 'kafe_tujuan', 'Id_Kafe', 'Id_Tujuan');
    }

    public function foto()
    {
        return $this->hasMany(KafeFoto::class, 'Id_Kafe', 'Id_Kafe')->orderBy('Id_Foto');
    }

    public function jam()
    {
        return $this->hasMany(JamOperasional::class, 'Id_Kafe', 'Id_Kafe')->orderBy('Hari');
    }

    /** Tipe meja kafe (berlaku untuk semua slot), dari kapasitas terkecil. */
    public function tipeMeja()
    {
        return $this->hasMany(TipeMeja::class, 'Id_Kafe', 'Id_Kafe')->orderBy('Kapasitas')->orderBy('Id_Tipe_Meja');
    }

    /** Rombongan terbesar yang bisa ditampung kafe saat semua meja kosong. */
    public function maksRombongan(): int
    {
        return \App\Services\AlokasiMeja::maksOrang(SlotWaktu::untukAlokasi($this->tipeMeja, true));
    }

    public function meja()
    {
        return $this->hasOne(KetersediaanMeja::class, 'Id_Kafe', 'Id_Kafe');
    }

    public function menu()
    {
        return $this->hasMany(MenuKafe::class, 'Id_Kafe', 'Id_Kafe');
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'Id_Kafe', 'Id_Kafe');
    }

    /* ---------- relasi modul reservasi ---------- */

    public function pemilik()
    {
        return $this->belongsTo(User::class, 'Id_Pemilik_Kafe', 'Id_User');
    }

    public function slots()
    {
        return $this->hasMany(SlotWaktu::class, 'Id_Kafe', 'Id_Kafe');
    }

    /** Kafe bisa direservasi bila terverifikasi dan punya slot waktu. */
    public function bisaReservasi(): bool
    {
        return $this->Status_Validasi === 'Terverifikasi' && $this->slots()->exists();
    }

    /* ---------- aksesor ---------- */

    /** [lat, lng] dari kolom Titik_Koordinat ("-6.59,106.81"), atau null. */
    public function getKoordinatAttribute(): ?array
    {
        $raw = $this->Titik_Koordinat;
        if (! $raw || ! str_contains($raw, ',')) {
            return null;
        }
        [$lat, $lng] = array_map('trim', explode(',', $raw, 2));
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }
        return [(float) $lat, (float) $lng];
    }

    public function getFotoUrlAttribute(): string
    {
        return $this->Foto_Kafe ? asset($this->Foto_Kafe) : asset('images/kafe-default.svg');
    }

    /** Teks kisaran harga, mis. "Rp 20 rb - Rp 55 rb". */
    public function getKisaranHargaAttribute(): ?string
    {
        if (! $this->Harga_Min && ! $this->Harga_Maks) {
            return null;
        }
        $fmt = fn ($n) => 'Rp ' . ($n >= 1000 ? rtrim(rtrim(number_format($n / 1000, 1, ',', '.'), '0'), ',') . ' rb' : $n);
        if ($this->Harga_Min && $this->Harga_Maks && $this->Harga_Min !== $this->Harga_Maks) {
            return $fmt($this->Harga_Min) . ' - ' . $fmt($this->Harga_Maks);
        }
        return $fmt($this->Harga_Min ?: $this->Harga_Maks);
    }

    /** Jam operasional hari ini (model JamOperasional) atau null. */
    public function jamHariIni(?Carbon $now = null): ?JamOperasional
    {
        $now = $now ?: Carbon::now();
        return $this->jam->firstWhere('Hari', $now->dayOfWeekIso);
    }

    /** Status buka/tutup saat ini, termasuk jam yang melewati tengah malam. */
    public function statusBuka(?Carbon $now = null): array
    {
        $now = $now ?: Carbon::now();
        if ($this->jam->isEmpty()) {
            return ['buka' => null, 'teks' => 'Jam operasional belum tersedia'];
        }

        $kemarin = $this->jam->firstWhere('Hari', $now->copy()->subDay()->dayOfWeekIso);
        $hariIni = $this->jamHariIni($now);
        $menit = $now->hour * 60 + $now->minute;

        // sisa jam dari kemarin yang melewati tengah malam
        if ($kemarin && ! $kemarin->Libur && $kemarin->melewatiTengahMalam() && $menit < $kemarin->tutupMenit()) {
            return ['buka' => true, 'teks' => 'Buka sampai ' . $kemarin->tutupLabel()];
        }

        if ($hariIni && ! $hariIni->Libur && $hariIni->Jam_Buka) {
            $buka = $hariIni->bukaMenit();
            $tutup = $hariIni->tutupMenit();
            if ($hariIni->melewatiTengahMalam()) {
                if ($menit >= $buka) {
                    return ['buka' => true, 'teks' => 'Buka sampai ' . $hariIni->tutupLabel()];
                }
            } elseif ($menit >= $buka && $menit < $tutup) {
                return ['buka' => true, 'teks' => 'Buka sampai ' . $hariIni->tutupLabel()];
            }
            if ($menit < $buka) {
                return ['buka' => false, 'teks' => 'Tutup, buka pukul ' . $hariIni->bukaLabel()];
            }
        }

        return ['buka' => false, 'teks' => 'Tutup'];
    }
}
