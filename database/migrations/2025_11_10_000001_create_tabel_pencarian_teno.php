<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema modul Pencarian dan Rekomendasi Kafe TENO (dipakai bersama modul Reservasi).
 *
 * Aman dijalankan di database lama (mis. teno2): tabel yang sudah ada tidak
 * dibuat ulang, hanya kolom baru yang belum ada yang ditambahkan.
 * Tidak memakai foreign key agar cocok dengan tabel hasil buatan manual.
 */
return new class extends Migration
{
    /** Buat tabel bila belum ada, atau tambahkan kolom yang belum ada. */
    private function ensure(string $table, callable $create, array $extra = []): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $create);
        }

        foreach ($extra as $column => $definition) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $definition($t));
            }
        }
    }

    public function up(): void
    {
        // ---------- tabel inti (sudah ada di proyek lama) ----------
        // Pengguna memakai tabel `users` bawaan Laravel (lihat migrasi 0001_...).
        // Kolom Id_User pada favorit/ulasan/preferensi berisi users.id.

        $this->ensure('kafe', function (Blueprint $t) {
            $t->increments('Id_Kafe');
            $t->unsignedBigInteger('Id_Pemilik_Kafe')->nullable()->index(); // users.id pemilik kafe
            $t->unsignedInteger('Id_Pelanggan')->nullable();
            $t->unsignedInteger('Id_Admin')->nullable();
            $t->string('Nama_Kafe', 150);
            $t->string('Foto_Kafe')->nullable();
            $t->text('Deskripsi_Kafe')->nullable();
            $t->decimal('Rating_Kafe', 3, 1)->nullable();
            $t->string('Lokasi_Kafe')->nullable();
            $t->string('Titik_Koordinat', 60)->nullable();
            $t->date('Tanggal_Berdiri')->nullable();
            $t->string('Status_Validasi', 30)->default('Draft');
            $t->unsignedInteger('Kapasitas_Kafe')->nullable();
            $t->text('Catatan_Admin')->nullable();
            $t->timestamp('deleted_at')->nullable();
        }, [
            // kolom baru untuk filter dan detail yang lengkap
            'Id_Kategori_Kafe' => fn ($t) => $t->unsignedInteger('Id_Kategori_Kafe')->nullable()->index(),
            'Kecamatan'        => fn ($t) => $t->string('Kecamatan', 60)->nullable(),
            'Tentang_Kafe'     => fn ($t) => $t->text('Tentang_Kafe')->nullable(),
            'Suasana'          => fn ($t) => $t->string('Suasana', 200)->nullable(),
            'Telepon'          => fn ($t) => $t->string('Telepon', 30)->nullable(),
            'WhatsApp'         => fn ($t) => $t->string('WhatsApp', 30)->nullable(),
            'Instagram'        => fn ($t) => $t->string('Instagram', 60)->nullable(),
            'Website'          => fn ($t) => $t->string('Website', 150)->nullable(),
            'Harga_Min'        => fn ($t) => $t->unsignedInteger('Harga_Min')->nullable(),
            'Harga_Maks'       => fn ($t) => $t->unsignedInteger('Harga_Maks')->nullable(),
        ]);

        $this->ensure('kafe_foto', function (Blueprint $t) {
            $t->increments('Id_Foto');
            $t->unsignedInteger('Id_Kafe')->index();
            $t->string('Foto');
            $t->string('Keterangan', 120)->nullable();
        }, [
            'Keterangan' => fn ($t) => $t->string('Keterangan', 120)->nullable(),
        ]);

        $this->ensure('kategori', function (Blueprint $t) {      // kategori MENU
            $t->increments('Id_Kategori');
            $t->string('Nama_Kategori', 80);
            $t->string('Deskripsi')->nullable();
        });

        $this->ensure('menu_kafe', function (Blueprint $t) {
            $t->increments('Id_Menu');
            $t->unsignedInteger('Id_Kategori')->nullable();
            $t->unsignedInteger('Id_Kafe')->index();
            $t->string('Foto_Menu')->nullable();
            $t->decimal('Harga', 12, 2)->default(0);
            $t->string('Nama_Menu', 120);
            $t->string('Jenis_Menu', 60)->nullable();
        }, [
            'Deskripsi_Menu' => fn ($t) => $t->string('Deskripsi_Menu', 200)->nullable(),
            'Menu_Andalan'   => fn ($t) => $t->boolean('Menu_Andalan')->default(false),
        ]);

        $this->ensure('ulasan', function (Blueprint $t) {
            $t->increments('Id_Ulasan');
            $t->text('Isi_Ulasan');
            $t->decimal('Rating', 2, 1);
            $t->string('Foto')->nullable();
            $t->string('Ulasan_Harga', 100)->nullable();
            $t->date('Tanggal_Ulasan')->nullable();
            $t->time('Waktu_Ulasan')->nullable();
            $t->unsignedInteger('Jumlah_Like')->default(0);
            $t->unsignedInteger('Id_Kafe')->index();
            $t->unsignedInteger('Id_User')->index();
            $t->text('Komentar_Pemilik')->nullable();
            $t->date('Tanggal_Komentar')->nullable();
        });

        $this->ensure('favorit', function (Blueprint $t) {
            $t->increments('Id_Favorit');
            $t->date('Tanggal')->nullable();
            $t->time('Waktu')->nullable();
            $t->unsignedInteger('Id_User')->index();
            $t->unsignedInteger('Id_Kafe')->index();
        });

        // ---------- tabel baru untuk modul pencarian ----------
        $this->ensure('kategori_kafe', function (Blueprint $t) {
            $t->increments('Id_Kategori_Kafe');
            $t->string('Nama_Kategori', 80);
            $t->string('Ikon', 40)->nullable();
            $t->string('Deskripsi')->nullable();
        });

        $this->ensure('fasilitas', function (Blueprint $t) {
            $t->increments('Id_Fasilitas');
            $t->string('Nama_Fasilitas', 80);
            $t->string('Kelompok', 40)->default('Umum');
            $t->string('Ikon', 40)->nullable();
        });

        $this->ensure('kafe_fasilitas', function (Blueprint $t) {
            $t->unsignedInteger('Id_Kafe');
            $t->unsignedInteger('Id_Fasilitas');
            $t->primary(['Id_Kafe', 'Id_Fasilitas']);
        });

        $this->ensure('tujuan_kunjungan', function (Blueprint $t) {
            $t->increments('Id_Tujuan');
            $t->string('Nama_Tujuan', 60);
            $t->string('Deskripsi')->nullable();
            $t->string('Ikon', 40)->nullable();
        });

        $this->ensure('kafe_tujuan', function (Blueprint $t) {
            $t->unsignedInteger('Id_Kafe');
            $t->unsignedInteger('Id_Tujuan');
            $t->primary(['Id_Kafe', 'Id_Tujuan']);
        });

        $this->ensure('bobot_kriteria', function (Blueprint $t) {
            $t->increments('Id_Bobot');
            $t->unsignedInteger('Id_Tujuan')->index();
            $t->string('Kriteria', 20);                 // preferensi | rating | jarak | meja
            $t->decimal('Bobot', 4, 3);
        });

        $this->ensure('ketersediaan_meja', function (Blueprint $t) {
            $t->increments('Id_Ketersediaan');
            $t->unsignedInteger('Id_Kafe')->unique();
            $t->unsignedInteger('Total_Meja')->default(0);
            $t->unsignedInteger('Meja_Tersedia')->default(0);
            $t->timestamp('Diperbarui_Pada')->nullable();
        });

        $this->ensure('jam_operasional', function (Blueprint $t) {
            $t->increments('Id_Jam');
            $t->unsignedInteger('Id_Kafe')->index();
            $t->unsignedTinyInteger('Hari');            // 1 = Senin ... 7 = Minggu
            $t->time('Jam_Buka')->nullable();
            $t->time('Jam_Tutup')->nullable();
            $t->boolean('Libur')->default(false);
        });

        $this->ensure('preferensi_pengguna', function (Blueprint $t) {
            $t->increments('Id_Preferensi');
            $t->unsignedInteger('Id_User')->unique();
            $t->unsignedInteger('Id_Tujuan')->nullable();
            $t->unsignedInteger('Budget_Maks')->nullable();
            $t->decimal('Jarak_Maks_Km', 5, 1)->nullable();
            $t->timestamp('Diperbarui_Pada')->nullable();
        });

        $this->ensure('preferensi_fasilitas', function (Blueprint $t) {
            $t->unsignedInteger('Id_Preferensi');
            $t->unsignedInteger('Id_Fasilitas');
            $t->primary(['Id_Preferensi', 'Id_Fasilitas']);
        });

        $this->ensure('hasil_rekomendasi', function (Blueprint $t) {
            $t->increments('Id_Hasil');
            $t->unsignedInteger('Id_Preferensi')->index();
            $t->unsignedInteger('Id_Kafe');
            $t->decimal('Skor_Preferensi', 5, 4)->nullable();
            $t->decimal('Skor_Rating', 5, 4)->nullable();
            $t->decimal('Skor_Jarak', 5, 4)->nullable();
            $t->decimal('Skor_Meja', 5, 4)->nullable();
            $t->decimal('Skor_Total', 5, 4);
            $t->unsignedSmallInteger('Peringkat');
            $t->timestamp('Dibuat_Pada')->nullable();
        });
    }

    public function down(): void
    {
        foreach ([
            'hasil_rekomendasi', 'preferensi_fasilitas', 'preferensi_pengguna', 'jam_operasional',
            'ketersediaan_meja', 'bobot_kriteria', 'kafe_tujuan', 'tujuan_kunjungan',
            'kafe_fasilitas', 'fasilitas', 'kategori_kafe',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
