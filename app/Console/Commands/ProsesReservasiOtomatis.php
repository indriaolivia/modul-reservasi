<?php

namespace App\Console\Commands;

use App\Services\ReservasiService;
use Illuminate\Console\Command;

class ProsesReservasiOtomatis extends Command
{
    protected $signature = 'reservasi:proses-otomatis';
    protected $description = 'Proses otomatis reservasi: DP kedaluwarsa, reservasi tanpa verifikasi, antrean lewat waktu, acc giliran otomatis, dan pengingat';

    public function handle(ReservasiService $service): int
    {
        $this->info($service->prosesOtomatis() . ' tindakan diproses.');
        return self::SUCCESS;
    }
}
