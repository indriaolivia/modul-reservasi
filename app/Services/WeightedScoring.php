<?php

namespace App\Services;

/**
 * Metode Weighted Scoring modul pencarian TENO.
 *
 *   S = W1.P + W2.R + W3.J + W4.M
 *
 * P = kecocokan preferensi, R = rating, J = jarak, M = ketersediaan meja.
 * Semua nilai kriteria berada di skala 0..1.
 *
 * Bila sebuah kriteria tidak dapat dinilai (mis. pengguna belum memberi
 * preferensi atau lokasi), kriteria itu dilewati dan bobot sisanya
 * dinormalisasi ulang sehingga total bobot tetap 1.
 */
class WeightedScoring
{
    public const KRITERIA = ['preferensi', 'rating', 'jarak', 'meja'];

    /** Skala 0..1 dengan pembatasan. */
    public static function klem(float $v): float
    {
        return max(0.0, min(1.0, $v));
    }

    /** R = rating / 5 */
    public static function nilaiRating(?float $rating): float
    {
        return self::klem(($rating ?? 0) / 5);
    }

    /** J = 1 - (jarak / jarak maksimum). Makin dekat makin tinggi. */
    public static function nilaiJarak(float $jarakM, float $jarakMaksM): float
    {
        return $jarakMaksM > 0 ? self::klem(1 - $jarakM / $jarakMaksM) : 1.0;
    }

    /** M = meja tersedia / total meja */
    public static function nilaiMeja(int $tersedia, int $total): ?float
    {
        return $total > 0 ? self::klem($tersedia / $total) : null;
    }

    /**
     * Nilai kecocokan budget: 1 bila seluruh kisaran harga masuk budget,
     * pecahan bila hanya sebagian, 0 bila semua menu di atas budget.
     */
    public static function nilaiBudget(?int $hargaMin, ?int $hargaMaks, int $budget): float
    {
        if (! $hargaMin && ! $hargaMaks) {
            return 0.5; // harga tidak diketahui: netral
        }
        $min = $hargaMin ?: $hargaMaks;
        $maks = $hargaMaks ?: $hargaMin;
        if ($maks <= $budget) {
            return 1.0;
        }
        if ($min > $budget) {
            return 0.0;
        }
        return self::klem(($budget - $min) / max(1, $maks - $min));
    }

    /**
     * @param  array<string, float|null>  $nilai  kunci: preferensi, rating, jarak, meja
     * @param  array<string, float>       $bobot  kunci sama; jumlahnya tidak harus 1
     * @return array{total: float, bobot: array<string,float>, nilai: array<string,float|null>}
     */
    public static function hitung(array $nilai, array $bobot): array
    {
        $dipakai = [];
        foreach (self::KRITERIA as $k) {
            if (($nilai[$k] ?? null) !== null && ($bobot[$k] ?? 0) > 0) {
                $dipakai[$k] = (float) $bobot[$k];
            }
        }

        $jumlah = array_sum($dipakai);
        if ($jumlah <= 0) {
            return ['total' => 0.0, 'bobot' => [], 'nilai' => $nilai];
        }

        $total = 0.0;
        $efektif = [];
        foreach ($dipakai as $k => $w) {
            $efektif[$k] = $w / $jumlah;
            $total += $efektif[$k] * $nilai[$k];
        }

        return ['total' => round($total, 4), 'bobot' => $efektif, 'nilai' => $nilai];
    }
}
