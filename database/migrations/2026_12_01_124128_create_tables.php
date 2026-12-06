<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema modul Reservasi TENO.
 *
 * Tabel `kafe` dan `menu_kafe` dibuat oleh migrasi modul pencarian
 * (kunci Id_Kafe dan Id_Menu), sehingga kedua modul memakai data kafe yang sama.
 * Pemilik kafe disimpan di kafe.Id_Pemilik_Kafe (= users.id).
 */
return new class extends Migration {
    /** Kolom kafe_id yang mengacu ke kafe.Id_Kafe (increments = unsigned int). */
    private function kafeId(Blueprint $t): void
    {
        $t->unsignedInteger('kafe_id');
        $t->foreign('kafe_id')->references('Id_Kafe')->on('kafe')->cascadeOnDelete();
    }

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('pelanggan')->after('email'); // pelanggan | pemilik
        });

        Schema::create('slot_waktu', function (Blueprint $t) {
            $t->id();
            $this->kafeId($t);
            $t->time('mulai');
            $t->time('selesai');
            $t->unsignedTinyInteger('jumlah_meja');
        });

        Schema::create('reservasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $this->kafeId($t);
            $t->foreignId('slot_waktu_id')->constrained('slot_waktu')->cascadeOnDelete();
            $t->date('tanggal');
            $t->unsignedTinyInteger('jumlah_orang');
            $t->unsignedInteger('total_pesanan')->default(0);
            $t->unsignedInteger('dp')->default(0);
            // waiting_list | menunggu | disetujui | terkonfirmasi | ditolak | dibatalkan
            $t->string('status', 20)->default('menunggu');
            $t->dateTime('batas_bayar')->nullable();
            $t->string('alasan_batal')->nullable();
            $t->timestamps();
            $t->index(['slot_waktu_id', 'tanggal', 'status']);
        });

        Schema::create('reservasi_menu', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservasi_id')->constrained('reservasi')->cascadeOnDelete();
            $t->unsignedInteger('menu_kafe_id');
            $t->foreign('menu_kafe_id')->references('Id_Menu')->on('menu_kafe');
            $t->unsignedSmallInteger('qty');
            $t->unsignedInteger('harga');
        });

        Schema::create('waiting_list', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservasi_id')->unique()->constrained('reservasi')->cascadeOnDelete();
            $this->kafeId($t);
            $t->foreignId('slot_waktu_id')->constrained('slot_waktu')->cascadeOnDelete();
            $t->date('tanggal');
            // menunggu | giliran | disetujui | keluar
            $t->string('status', 20)->default('menunggu');
            $t->dateTime('masuk_at');
            $t->timestamps();
            $t->index(['slot_waktu_id', 'tanggal', 'status', 'masuk_at']);
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservasi_id')->unique()->constrained('reservasi')->cascadeOnDelete();
            $t->string('metode')->nullable();
            $t->unsignedInteger('nominal');
            // belum_bayar | lunas | kedaluwarsa | batal | dikembalikan
            $t->string('status', 20)->default('belum_bayar');
            $t->dateTime('dibayar_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('waiting_list');
        Schema::dropIfExists('reservasi_menu');
        Schema::dropIfExists('reservasi');
        Schema::dropIfExists('slot_waktu');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
