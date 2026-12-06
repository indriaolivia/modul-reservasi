<?php

use App\Http\Controllers\FavoritController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KafeController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\Pemilik\MejaController;
use App\Http\Controllers\Pemilik\ReservasiMasukController;
use App\Http\Controllers\Pemilik\WaitingListController as PemilikWaitingListController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\WaitingListController;
use Illuminate\Support\Facades\Route;

/* ---------- publik: tamu boleh mencari dan melihat detail kafe ---------- */
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/home', '/');
Route::get('/kafe', [KafeController::class, 'index'])->name('kafe.index');
Route::get('/kafe/{id}', [KafeController::class, 'show'])->whereNumber('id')->name('kafe.show');
Route::get('/peta', [PetaController::class, 'index'])->name('peta.index');
Route::redirect('/nearby', '/peta');

// Setelah login, arahkan sesuai peran.
Route::get('/dashboard', function () {
    return request()->user()->isPemilik()
        ? redirect()->route('pemilik.reservasi.index')
        : redirect()->route('kafe.index');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifikasi (pelanggan & pemilik)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');

    // Favorit (modul pencarian)
    Route::get('/favorit', [FavoritController::class, 'index'])->name('favorit.index');
    Route::post('/favorit/toggle', [FavoritController::class, 'toggle'])->name('favorit.toggle');
    Route::delete('/favorit/{id}', [FavoritController::class, 'destroy'])->name('favorit.destroy');

    // Pelanggan: reservasi, waiting list, pembayaran DP
    Route::middleware('role:pelanggan')->group(function () {
        Route::get('/kafe/{kafe}/reservasi', [ReservasiController::class, 'create'])->whereNumber('kafe')->name('reservasi.create');
        Route::post('/kafe/{kafe}/reservasi', [ReservasiController::class, 'store'])->whereNumber('kafe')->name('reservasi.store');
        Route::get('/reservasi-saya', [ReservasiController::class, 'index'])->name('reservasi.index');
        Route::get('/reservasi/{reservasi}/batalkan', [ReservasiController::class, 'formBatal'])->name('reservasi.batal');
        Route::post('/reservasi/{reservasi}/batalkan', [ReservasiController::class, 'batalkan'])->name('reservasi.batalkan');
        Route::post('/reservasi/{reservasi}/refund', [ReservasiController::class, 'isiRefund'])->name('reservasi.refund');
        Route::get('/waiting-list-saya', [WaitingListController::class, 'index'])->name('waitinglist.index');
        Route::post('/waiting-list/{waitingList}/keluar', [WaitingListController::class, 'keluar'])->name('waitinglist.keluar');
        Route::get('/reservasi/{reservasi}/pembayaran', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('/reservasi/{reservasi}/pembayaran', [PembayaranController::class, 'bayar'])->name('pembayaran.bayar');
        Route::get('/reservasi/{reservasi}', [ReservasiController::class, 'show'])->whereNumber('reservasi')->name('reservasi.show');
    });

    // Pemilik kafe
    Route::middleware('role:pemilik')->prefix('pemilik')->name('pemilik.')->group(function () {
        Route::get('/reservasi', [ReservasiMasukController::class, 'index'])->name('reservasi.index');
        Route::post('/reservasi/{reservasi}/setujui', [ReservasiMasukController::class, 'setujui'])->name('reservasi.setujui');
        Route::get('/reservasi/{reservasi}', [ReservasiMasukController::class, 'show'])->whereNumber('reservasi')->name('reservasi.show');
        Route::post('/reservasi/{reservasi}/waiting-list', [ReservasiMasukController::class, 'waitingList'])->name('reservasi.waitinglist');
        Route::post('/reservasi/{reservasi}/tolak', [ReservasiMasukController::class, 'tolak'])->name('reservasi.tolak');
        Route::post('/reservasi/{reservasi}/kehadiran', [ReservasiMasukController::class, 'kehadiran'])->name('reservasi.kehadiran');
        Route::post('/reservasi/{reservasi}/batalkan', [ReservasiMasukController::class, 'batalkan'])->name('reservasi.batalkan');
        Route::post('/reservasi/{reservasi}/refund-selesai', [ReservasiMasukController::class, 'selesaikanRefund'])->name('reservasi.refund');
        Route::get('/meja', [MejaController::class, 'index'])->name('meja.index');
        Route::post('/kafe/{kafe}/meja', [MejaController::class, 'store'])->whereNumber('kafe')->name('meja.store');
        Route::put('/meja/{tipe}', [MejaController::class, 'update'])->name('meja.update');
        Route::delete('/meja/{tipe}', [MejaController::class, 'destroy'])->name('meja.destroy');
        Route::get('/waiting-list', [PemilikWaitingListController::class, 'index'])->name('waitinglist.index');
        Route::post('/waiting-list/{waitingList}/validasi', [PemilikWaitingListController::class, 'validasi'])->name('waitinglist.validasi');
        Route::post('/waiting-list/{waitingList}/keluarkan', [PemilikWaitingListController::class, 'keluarkan'])->name('waitinglist.keluarkan');
    });
});

require __DIR__.'/auth.php';
