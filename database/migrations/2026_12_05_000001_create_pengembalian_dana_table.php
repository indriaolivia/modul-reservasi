<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengembalian DP (refund) saat reservasi yang DP-nya lunas dibatalkan.
 * Jalankan hanya file ini:
 *   php artisan migrate --path=database/migrations/2026_12_05_000001_create_pengembalian_dana_table.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian_dana', function (Blueprint $t) {
            $t->increments('Id_Pengembalian');
            $t->unsignedInteger('Id_Pembayaran')->unique();
            $t->unsignedInteger('Nominal');
            // menunggu_data (pelanggan belum isi rekening) | diproses (menunggu transfer pemilik) | selesai
            $t->string('Status', 20)->default('menunggu_data');
            $t->string('Metode_Tujuan', 40)->nullable();   // mis. "Transfer Bank - BCA", "E-Wallet - DANA"
            $t->string('Nomor_Tujuan', 40)->nullable();
            $t->string('Atas_Nama', 100)->nullable();
            $t->string('Catatan', 200)->nullable();         // catatan / no. referensi transfer dari pemilik
            $t->dateTime('Diminta_Pada')->nullable();
            $t->dateTime('Selesai_Pada')->nullable();

            $t->foreign('Id_Pembayaran')->references('Id_Pembayaran')->on('pembayaran')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian_dana');
    }
};
