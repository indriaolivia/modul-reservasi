<?php

namespace App\Http\Middleware;

use App\Services\ReservasiService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cadangan bila scheduler (php artisan schedule:work) tidak berjalan:
 * proses otomatis reservasi dijalankan maksimal sekali per menit,
 * SETELAH respons dikirim ke browser sehingga tidak memperlambat halaman.
 */
class ProsesReservasiOtomatis
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! Cache::add('reservasi:proses-otomatis', true, 60)) {
            return;
        }
        try {
            app(ReservasiService::class)->prosesOtomatis();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
