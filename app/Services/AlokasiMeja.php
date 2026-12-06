<?php

namespace App\Services;

/**
 * Memilih meja untuk sebuah rombongan dari meja yang tersedia.
 *
 * Kandidat:
 *  - satu meja yang muat, atau
 *  - gabungan 2..MAKS_GABUNG meja yang semuanya boleh digabung.
 * Kandidat terbaik = kursi terbuang paling sedikit, lalu jumlah meja paling sedikit,
 * lalu meja terbesar yang dipakai paling kecil (meja besar disimpan untuk rombongan besar).
 *
 * Contoh (meja 2, 4, 8 orang): 2 orang -> meja 2; 3 orang -> meja 4; 6 orang -> 4+2;
 * 8 orang -> meja 8; 10 orang -> 8+2.
 *
 * Algoritma yang sama ditulis ulang di JavaScript halaman reservasi (resources/views/reservasi/create.blade.php)
 * untuk pratinjau; keputusan akhir tetap di server.
 */
class AlokasiMeja
{
    public const MAKS_GABUNG = 3;

    /**
     * @param  array<int, array{id:int, nama:string, kapasitas:int, sisa:int, gabung:bool}>  $meja
     * @return array{meja: array<int,int>, kursi: int, jumlah: int}|null  meja: [id tipe => jumlah meja]
     */
    public static function rencanakan(array $meja, int $orang): ?array
    {
        $meja = array_values(array_filter($meja, fn ($m) => $m['sisa'] > 0 && $m['kapasitas'] > 0));
        $terbaik = null;

        $nilai = function (array $pilih) use ($meja, $orang) {
            $kursi = 0; $n = 0; $maks = 0;
            foreach ($pilih as $i => $j) { $kursi += $meja[$i]['kapasitas'] * $j; $n += $j; $maks = max($maks, $meja[$i]['kapasitas']); }
            return $kursi < $orang ? null : [$kursi - $orang, $n, $maks, $kursi];
        };
        $coba = function (array $pilih) use (&$terbaik, $nilai, $meja) {
            if (! $v = $nilai($pilih)) return;
            if ($terbaik === null || array_slice($v, 0, 3) < array_slice($terbaik['v'], 0, 3)) {
                $hasil = [];
                foreach ($pilih as $i => $j) $hasil[$meja[$i]['id']] = $j;
                $terbaik = ['v' => $v, 'meja' => $hasil];
            }
        };

        // 1 meja
        foreach ($meja as $i => $m) $coba([$i => 1]);

        // gabungan 2..MAKS_GABUNG meja (kombinasi dengan pengulangan, hanya meja yang boleh digabung)
        $gabung = array_keys(array_filter($meja, fn ($m) => $m['gabung']));
        $susun = function (array $pilih, int $mulai, int $sisaSlot) use (&$susun, $gabung, $meja, $coba) {
            if (array_sum($pilih) >= 2) $coba($pilih);
            if ($sisaSlot === 0) return;
            for ($k = $mulai; $k < count($gabung); $k++) {
                $i = $gabung[$k];
                if (($pilih[$i] ?? 0) >= $meja[$i]['sisa']) continue;
                $baru = $pilih; $baru[$i] = ($baru[$i] ?? 0) + 1;
                $susun($baru, $k, $sisaSlot - 1);
            }
        };
        $susun([], 0, self::MAKS_GABUNG);

        return $terbaik ? ['meja' => $terbaik['meja'], 'kursi' => $terbaik['v'][3], 'jumlah' => $terbaik['v'][1]] : null;
    }

    /** Rombongan terbesar yang masih bisa ditampung dari meja yang tersedia. */
    public static function maksOrang(array $meja): int
    {
        $tunggal = 0;
        $kap = [];
        foreach ($meja as $m) {
            if ($m['sisa'] < 1) continue;
            $tunggal = max($tunggal, $m['kapasitas']);
            if ($m['gabung']) {
                for ($j = 0; $j < min($m['sisa'], self::MAKS_GABUNG); $j++) $kap[] = $m['kapasitas'];
            }
        }
        rsort($kap);
        $gabung = count($kap) >= 2 ? array_sum(array_slice($kap, 0, self::MAKS_GABUNG)) : 0;
        return max($tunggal, $gabung);
    }

    /** "1 Meja besar + 1 Meja kecil" dari [id tipe => jumlah] dan koleksi tipe meja. */
    public static function label(array $alokasi, $tipe): string
    {
        return collect($alokasi)->map(fn ($j, $id) => $j . ' ' . ($tipe->firstWhere('Id_Tipe_Meja', $id)?->Nama_Tipe ?? 'meja'))
            ->implode(' + ');
    }
}
