<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe meja per kafe (mis. kecil 2 orang, reguler 4 orang, besar 8 orang) dan
 * meja yang dialokasikan untuk tiap reservasi.
 *
 * Data lama dipindahkan: tiap kafe yang punya slot mendapat "Meja reguler" (4 orang)
 * sebanyak Jumlah_Meja terbesar dari slot-slotnya, dan tiap reservasi lama yang sudah memakai meja
 * dialokasikan ceil(jumlah_orang / 4) meja reguler (sama dengan perhitungan sebelumnya).
 * Reservasi yang belum disetujui (menunggu / ditolak / antrean belum giliran) tidak dialokasikan.
 *
 * Jalankan hanya file ini:
 *   php artisan migrate --path=database/migrations/2026_12_05_000002_create_tipe_meja_tables.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_meja', function (Blueprint $t) {
            $t->increments('Id_Tipe_Meja');
            $t->unsignedInteger('Id_Kafe');
            $t->string('Nama_Tipe', 50);
            $t->unsignedTinyInteger('Kapasitas');          // maks. orang per meja
            $t->unsignedSmallInteger('Jumlah');            // banyak meja tipe ini (0 = tidak dipakai)
            $t->boolean('Bisa_Digabung')->default(true);   // boleh digabung dengan meja lain untuk rombongan
            $t->index('Id_Kafe');
            $t->foreign('Id_Kafe')->references('Id_Kafe')->on('kafe')->cascadeOnDelete();
        });

        Schema::create('reservasi_meja', function (Blueprint $t) {
            $t->increments('Id_Reservasi_Meja');
            $t->unsignedInteger('Id_Reservasi');
            $t->unsignedInteger('Id_Tipe_Meja');
            $t->unsignedSmallInteger('Jumlah');
            $t->unique(['Id_Reservasi', 'Id_Tipe_Meja']);
            $t->foreign('Id_Reservasi')->references('Id_Reservasi')->on('reservasi')->cascadeOnDelete();
            $t->foreign('Id_Tipe_Meja')->references('Id_Tipe_Meja')->on('tipe_meja')->restrictOnDelete();
        });

        // ---- pindahkan data lama ----
        $kafe = DB::table('slot_waktu')->select('Id_Kafe', DB::raw('MAX(Jumlah_Meja) AS meja'))->groupBy('Id_Kafe')->get();
        foreach ($kafe as $k) {
            $idTipe = DB::table('tipe_meja')->insertGetId([
                'Id_Kafe' => $k->Id_Kafe, 'Nama_Tipe' => 'Meja reguler', 'Kapasitas' => 4,
                'Jumlah' => $k->meja, 'Bisa_Digabung' => true,
            ], 'Id_Tipe_Meja');

            $giliran = DB::table('waiting_list')->where('Status', 'giliran')->pluck('Id_Reservasi');
            DB::table('reservasi')->where('Id_Kafe', $k->Id_Kafe)->orderBy('Id_Reservasi')
                ->where(fn ($q) => $q->whereNotIn('Status', ['menunggu', 'ditolak', 'waiting_list'])->orWhereIn('Id_Reservasi', $giliran))
                ->each(function ($r) use ($idTipe) {
                    DB::table('reservasi_meja')->insert([
                        'Id_Reservasi' => $r->Id_Reservasi, 'Id_Tipe_Meja' => $idTipe,
                        'Jumlah' => max(1, (int) ceil($r->Jumlah_Orang / 4)),
                    ]);
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi_meja');
        Schema::dropIfExists('tipe_meja');
    }
};
