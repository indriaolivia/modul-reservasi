<?php

namespace App\Services;

use App\Models\BobotKriteria;
use App\Models\HasilRekomendasi;
use App\Models\Kafe;
use App\Models\PreferensiPengguna;
use App\Models\TujuanKunjungan;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Pencarian, penyaringan, dan pemeringkatan kafe.
 *
 * Alur: validasi input -> ambil kandidat dari basis data -> hitung jarak ->
 * terapkan filter -> normalisasi nilai kriteria -> hitung skor Weighted
 * Scoring -> urutkan -> (opsional) simpan ke hasil_rekomendasi.
 */
class PencarianKafe
{
    public const URUTAN = [
        'rekomendasi' => 'Paling sesuai',
        'rating'      => 'Rating tertinggi',
        'terdekat'    => 'Terdekat',
        'termurah'    => 'Harga termurah',
        'terbaru'     => 'Terbaru',
    ];

    public const BUDGET = [
        25000  => 'Rata-rata Rp 25 rb ke bawah',
        50000  => 'Rata-rata Rp 50 rb ke bawah',
        75000  => 'Rata-rata Rp 75 rb ke bawah',
        100000 => 'Rata-rata Rp 100 rb ke bawah',
        150000 => 'Rata-rata Rp 150 rb ke bawah',
    ];

    public const JARAK = [1 => '1 km', 3 => '3 km', 5 => '5 km', 10 => '10 km'];

    /** Rapikan dan batasi input mentah dari request. */
    public function bersihkan(array $in): array
    {
        $ids = fn ($v) => array_values(array_unique(array_filter(array_map('intval', (array) $v))));
        $num = fn ($v) => is_numeric($v) ? (float) $v : null;

        $lat = $num($in['lat'] ?? null);
        $lng = $num($in['lng'] ?? null);
        if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
            $lat = $lng = null;
        }

        $urut = $in['urut'] ?? 'rekomendasi';

        return [
            'q'               => trim((string) ($in['q'] ?? '')),
            'kategori'        => $ids($in['kategori'] ?? []),
            'kecamatan'       => array_values(array_filter((array) ($in['kecamatan'] ?? []), 'is_string')),
            'fasilitas'       => $ids($in['fasilitas'] ?? []),
            'fasilitas_wajib' => ! isset($in['kirim']) || ! empty($in['fasilitas_wajib']),
            'tujuan'          => ($t = (int) ($in['tujuan'] ?? 0)) > 0 ? $t : null,
            'budget'          => ($b = (int) ($in['budget'] ?? 0)) > 0 ? $b : null,
            'rating_min'      => ($r = $num($in['rating_min'] ?? null)) && $r > 0 ? min(5, $r) : null,
            'jarak_km'        => ($j = $num($in['jarak_km'] ?? null)) && $j > 0 ? $j : null,
            'buka_sekarang'   => ! empty($in['buka_sekarang']),
            'meja_tersedia'   => ! empty($in['meja_tersedia']),
            'lat'             => $lat,
            'lng'             => $lng,
            'urut'            => array_key_exists($urut, self::URUTAN) ? $urut : 'rekomendasi',
            'page'            => max(1, (int) ($in['page'] ?? 1)),
        ];
    }

    /** Jumlah filter/preferensi yang sedang aktif (untuk lencana dan tombol reset). */
    public function jumlahAktif(array $f): int
    {
        return count(array_filter([
            $f['q'] !== '', $f['kategori'], $f['kecamatan'], $f['fasilitas'], $f['tujuan'], $f['budget'],
            $f['rating_min'], $f['jarak_km'], $f['buka_sekarang'], $f['meja_tersedia'],
        ]));
    }

    /** Apakah ada preferensi yang membuat nilai P dan skor kecocokan bermakna. */
    public function adaPreferensi(array $f): bool
    {
        return (bool) ($f['tujuan'] || $f['budget'] || $f['fasilitas']);
    }

    /** Bobot kriteria untuk tujuan terpilih, atau bobot bawaan. */
    public function bobot(?int $idTujuan): array
    {
        if ($idTujuan) {
            $rows = BobotKriteria::where('Id_Tujuan', $idTujuan)->pluck('Bobot', 'Kriteria')->all();
            if (array_sum($rows) > 0) {
                return array_map('floatval', $rows);
            }
        }
        return config('teno.bobot_default');
    }

    /**
     * @return Collection<int, Kafe>  sudah berisi jarak_m, skor, skor_detail, status
     */
    public function cari(array $f, ?Carbon $now = null): Collection
    {
        $now = $now ?: Carbon::now();

        $q = Kafe::aktif()->with(['kategori', 'fasilitas', 'jam', 'meja', 'tujuan'])->withCount('slots');

        if ($f['q'] !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['q']) . '%';
            $q->where(function ($w) use ($like) {
                $w->where('Nama_Kafe', 'like', $like)
                  ->orWhere('Lokasi_Kafe', 'like', $like)
                  ->orWhere('Deskripsi_Kafe', 'like', $like)
                  ->orWhere('Suasana', 'like', $like)
                  ->orWhere('Kecamatan', 'like', $like);
            });
        }
        if ($f['kategori']) {
            $q->whereIn('Id_Kategori_Kafe', $f['kategori']);
        }
        if ($f['kecamatan']) {
            $q->whereIn('Kecamatan', $f['kecamatan']);
        }
        if ($f['rating_min']) {
            $q->where('Rating_Kafe', '>=', $f['rating_min']);
        }
        if ($f['budget']) {
            // Kafe lolos bila harga tengah (rata-rata Harga_Min dan Harga_Maks)
            // tidak melebihi budget. Bila salah satu kosong/0, pakai yang ada.
            // Kafe tanpa data harga sama sekali tetap tampil.
            $q->where(function ($w) use ($f) {
                $w->whereRaw(
                    'CASE WHEN Harga_Min > 0 AND Harga_Maks > 0 THEN (Harga_Min + Harga_Maks) / 2
                          ELSE COALESCE(NULLIF(Harga_Min, 0), NULLIF(Harga_Maks, 0)) END <= ?',
                    [$f['budget']]
                )
                  ->orWhere(function ($n) {
                      $n->where(fn ($a) => $a->whereNull('Harga_Min')->orWhere('Harga_Min', 0))
                        ->where(fn ($a) => $a->whereNull('Harga_Maks')->orWhere('Harga_Maks', 0));
                  });
            });
        }
        if ($f['meja_tersedia']) {
            $q->whereHas('meja', fn ($m) => $m->where('Meja_Tersedia', '>', 0));
        }
        if ($f['fasilitas'] && $f['fasilitas_wajib']) {
            foreach ($f['fasilitas'] as $idFasilitas) {
                $q->whereHas('fasilitas', fn ($w) => $w->where('fasilitas.Id_Fasilitas', $idFasilitas));
            }
        }

        $kandidat = $q->get();

        // ---- jarak (Haversine) ----
        $punyaLokasi = $f['lat'] !== null && $f['lng'] !== null;
        foreach ($kandidat as $k) {
            $k->jarak_m = null;
            if ($punyaLokasi && ($c = $k->koordinat)) {
                $k->jarak_m = (int) round(self::haversine($f['lat'], $f['lng'], $c[0], $c[1]));
            }
        }
        if ($punyaLokasi && $f['jarak_km']) {
            $batas = $f['jarak_km'] * 1000;
            $kandidat = $kandidat->filter(fn ($k) => $k->jarak_m !== null && $k->jarak_m <= $batas);
        }

        // ---- jam operasional ----
        foreach ($kandidat as $k) {
            $k->status = $k->statusBuka($now);
        }
        if ($f['buka_sekarang']) {
            $kandidat = $kandidat->filter(fn ($k) => $k->status['buka'] === true);
        }

        // ---- Weighted Scoring ----
        $bobot = $this->bobot($f['tujuan']);
        $jarakMaks = max(config('teno.jarak_ref_min'), (float) $kandidat->max('jarak_m'));
        $fasilitasDipilih = $f['fasilitas'];

        foreach ($kandidat as $k) {
            $komponen = [];
            if ($f['budget']) {
                $komponen[] = WeightedScoring::nilaiBudget($k->Harga_Min, $k->Harga_Maks, $f['budget']);
            }
            if ($f['tujuan']) {
                $komponen[] = $k->tujuan->contains('Id_Tujuan', $f['tujuan']) ? 1.0 : 0.0;
            }
            if ($fasilitasDipilih) {
                $punya = $k->fasilitas->pluck('Id_Fasilitas')->intersect($fasilitasDipilih)->count();
                $komponen[] = $punya / count($fasilitasDipilih);
            }

            $hasil = WeightedScoring::hitung([
                'preferensi' => $komponen ? array_sum($komponen) / count($komponen) : null,
                'rating'     => WeightedScoring::nilaiRating($k->Rating_Kafe),
                'jarak'      => $k->jarak_m !== null ? WeightedScoring::nilaiJarak($k->jarak_m, $jarakMaks) : null,
                'meja'       => $k->meja ? WeightedScoring::nilaiMeja((int) $k->meja->Meja_Tersedia, (int) $k->meja->Total_Meja) : null,
            ], $bobot);

            $k->skor = $hasil['total'];
            $k->skor_detail = $hasil;
        }

        return $this->urutkan($kandidat, $f['urut'])->values();
    }

    private function urutkan(Collection $c, string $urut): Collection
    {
        return match ($urut) {
            'rating'   => $c->sortBy([['Rating_Kafe', 'desc'], ['skor', 'desc']]),
            'terdekat' => $c->sortBy(fn ($k) => $k->jarak_m ?? PHP_INT_MAX),
            'termurah' => $c->sortBy(fn ($k) => $k->Harga_Min ?: PHP_INT_MAX),
            'terbaru'  => $c->sortByDesc(fn ($k) => (string) $k->Tanggal_Berdiri),
            default    => $c->sortBy([['skor', 'desc'], ['Rating_Kafe', 'desc'], ['Nama_Kafe', 'asc']]),
        };
    }

    public function paginasi(Collection $hasil, int $halaman, string $path, array $query): LengthAwarePaginator
    {
        $per = config('teno.per_halaman');
        return (new LengthAwarePaginator(
            $hasil->forPage($halaman, $per)->values(),
            $hasil->count(),
            $per,
            $halaman,
            ['path' => $path, 'query' => $query]
        ));
    }

    /** Simpan preferensi terakhir dan 20 hasil teratas milik pengguna. */
    public function simpan(int $idUser, array $f, Collection $hasil): void
    {
        $pref = PreferensiPengguna::updateOrCreate(
            ['Id_User' => $idUser],
            [
                'Id_Tujuan'       => $f['tujuan'],
                'Budget_Maks'     => $f['budget'],
                'Jarak_Maks_Km'   => $f['jarak_km'],
                'Diperbarui_Pada' => now(),
            ]
        );
        $pref->fasilitas()->sync($f['fasilitas']);

        HasilRekomendasi::where('Id_Preferensi', $pref->Id_Preferensi)->delete();
        $rows = [];
        foreach ($hasil->take(20)->values() as $i => $k) {
            $n = $k->skor_detail['nilai'];
            $rows[] = [
                'Id_Preferensi'   => $pref->Id_Preferensi,
                'Id_Kafe'         => $k->Id_Kafe,
                'Skor_Preferensi' => $n['preferensi'],
                'Skor_Rating'     => $n['rating'],
                'Skor_Jarak'      => $n['jarak'],
                'Skor_Meja'       => $n['meja'],
                'Skor_Total'      => $k->skor,
                'Peringkat'       => $i + 1,
                'Dibuat_Pada'     => now(),
            ];
        }
        if ($rows) {
            HasilRekomendasi::insert($rows);
        }
    }

    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function labelJarak(?int $m): ?string
    {
        if ($m === null) {
            return null;
        }
        return $m < 1000 ? $m . ' m' : number_format($m / 1000, 1, ',', '.') . ' km';
    }
}
