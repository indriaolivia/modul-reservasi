<?php

namespace Tests\Unit;

use App\Services\WeightedScoring;
use PHPUnit\Framework\TestCase;

class WeightedScoringTest extends TestCase
{
    public function test_rumus_s_sama_dengan_penjumlahan_berbobot(): void
    {
        // contoh pada laporan: Kafe A
        $h = WeightedScoring::hitung(
            ['preferensi' => 0.9, 'rating' => 0.9, 'jarak' => 0.8, 'meja' => 0.7],
            ['preferensi' => 0.4, 'rating' => 0.3, 'jarak' => 0.2, 'meja' => 0.1]
        );
        $this->assertEqualsWithDelta(0.86, $h['total'], 0.0001);

        // contoh Kafe B
        $h = WeightedScoring::hitung(
            ['preferensi' => 0.6, 'rating' => 1.0, 'jarak' => 0.5, 'meja' => 0.9],
            ['preferensi' => 0.4, 'rating' => 0.3, 'jarak' => 0.2, 'meja' => 0.1]
        );
        $this->assertEqualsWithDelta(0.73, $h['total'], 0.0001);
    }

    public function test_kriteria_kosong_dilewati_dan_bobot_dinormalisasi_ulang(): void
    {
        $h = WeightedScoring::hitung(
            ['preferensi' => null, 'rating' => 1.0, 'jarak' => null, 'meja' => 0.5],
            ['preferensi' => 0.4, 'rating' => 0.3, 'jarak' => 0.2, 'meja' => 0.1]
        );
        $this->assertEqualsWithDelta(1.0, array_sum($h['bobot']), 0.0001);
        // rating 0.3/0.4 = 0.75, meja 0.1/0.4 = 0.25 -> 0.75*1 + 0.25*0.5 = 0.875
        $this->assertEqualsWithDelta(0.875, $h['total'], 0.0001);
    }

    public function test_normalisasi_kriteria(): void
    {
        $this->assertSame(0.9, WeightedScoring::nilaiRating(4.5));
        $this->assertEqualsWithDelta(0.8, WeightedScoring::nilaiJarak(200, 1000), 0.0001);
        $this->assertSame(0.0, WeightedScoring::nilaiJarak(5000, 1000));
        $this->assertSame(0.5, WeightedScoring::nilaiMeja(5, 10));
        $this->assertNull(WeightedScoring::nilaiMeja(0, 0));
    }

    public function test_nilai_budget(): void
    {
        $this->assertSame(1.0, WeightedScoring::nilaiBudget(10000, 40000, 50000));
        $this->assertSame(0.0, WeightedScoring::nilaiBudget(60000, 90000, 50000));
        $this->assertEqualsWithDelta(0.5, WeightedScoring::nilaiBudget(20000, 60000, 40000), 0.0001);
    }
}
