<?php

namespace Database\Seeders;

use App\Models\BobotKriteria;
use App\Models\Fasilitas;
use App\Models\Kafe;
use App\Models\KafeFoto;
use App\Models\Kategori;
use App\Models\KategoriKafe;
use App\Models\KetersediaanMeja;
use App\Models\MenuKafe;
use App\Models\TujuanKunjungan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh modul pencarian TENO.
 *
 * Nama kafe, alamat, koordinat, jam buka, dan nomor telepon berasal dari
 * listing publik (Wanderlog / Google Maps, dicek November 2026). Deskripsi,
 * tentang, suasana, fasilitas, harga, menu, jumlah meja, foto, dan ulasan
 * adalah DATA CONTOH untuk mencoba fitur; ganti dengan data asli kafe.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2025);

        $kategori = $this->kategori();
        $fasilitas = $this->fasilitas();
        $tujuan = $this->tujuan();
        $menuKat = $this->kategoriMenu();
        $users = $this->users();

        foreach ($this->dataKafe() as $d) {
            $kafe = Kafe::create([
                'Nama_Kafe'        => $d['nama'],
                'Foto_Kafe'        => $d['foto'][0],
                'Deskripsi_Kafe'   => $d['deskripsi'],
                'Tentang_Kafe'     => $d['tentang'],
                'Suasana'          => $d['suasana'],
                'Lokasi_Kafe'      => $d['alamat'],
                'Kecamatan'        => $d['kecamatan'],
                'Titik_Koordinat'  => $d['koordinat'],
                'Tanggal_Berdiri'  => $d['berdiri'],
                'Kapasitas_Kafe'   => $d['kapasitas'],
                'Status_Validasi'  => 'Terverifikasi',
                'Id_Kategori_Kafe' => $kategori[$d['kategori']],
                'Telepon'          => $d['telepon'],
                'WhatsApp'         => $d['wa'] ?? null,
                'Instagram'        => $d['ig'] ?? null,
                'Website'          => $d['web'] ?? null,
                'Harga_Min'        => $d['harga'][0],
                'Harga_Maks'       => $d['harga'][1],
            ]);

            foreach (array_slice($d['foto'], 1) as $i => $f) {
                KafeFoto::create(['Id_Kafe' => $kafe->Id_Kafe, 'Foto' => $f, 'Keterangan' => $d['ketFoto'][$i] ?? null]);
            }

            $kafe->fasilitas()->sync(array_map(fn ($n) => $fasilitas[$n], $d['fasilitas']));
            $kafe->tujuan()->sync(array_map(fn ($n) => $tujuan[$n], $d['tujuan']));

            foreach ($d['jam'] as $hari => [$buka, $tutup]) {
                DB::table('jam_operasional')->insert([
                    'Id_Kafe' => $kafe->Id_Kafe, 'Hari' => $hari,
                    'Jam_Buka' => $buka, 'Jam_Tutup' => $tutup, 'Libur' => $buka === null,
                ]);
            }

            KetersediaanMeja::create([
                'Id_Kafe' => $kafe->Id_Kafe, 'Total_Meja' => $d['meja'][0], 'Meja_Tersedia' => $d['meja'][1],
                'Diperbarui_Pada' => now(),
            ]);

            foreach ($d['menu'] as [$kat, $nama, $harga, $ket, $andalan, $foto]) {
                MenuKafe::create([
                    'Id_Kafe' => $kafe->Id_Kafe, 'Id_Kategori' => $menuKat[$kat], 'Nama_Menu' => $nama, 'Harga' => $harga,
                    'Deskripsi_Menu' => $ket, 'Menu_Andalan' => $andalan, 'Foto_Menu' => $foto, 'Jenis_Menu' => $kat,
                ]);
            }

            $this->ulasan($kafe, $d['mutu'], $users);
        }
    }

    /* ---------------- referensi ---------------- */

    private function kategori(): array
    {
        $map = [];
        foreach ([
            ['Coffee Shop', 'fa-mug-hot', 'Fokus pada kopi dan minuman'],
            ['Kafe & Resto', 'fa-utensils', 'Kopi plus makanan berat'],
            ['Outdoor & Garden', 'fa-tree', 'Suasana terbuka dan hijau'],
            ['Co-working Cafe', 'fa-laptop', 'Nyaman untuk bekerja'],
            ['Kedai Kopi', 'fa-store', 'Kedai kopi santai dan merakyat'],
        ] as [$n, $i, $d]) {
            $map[$n] = KategoriKafe::create(['Nama_Kategori' => $n, 'Ikon' => $i, 'Deskripsi' => $d])->Id_Kategori_Kafe;
        }
        return $map;
    }

    private function fasilitas(): array
    {
        $map = [];
        foreach ([
            ['Kenyamanan', 'WiFi', 'fa-wifi'], ['Kenyamanan', 'Colokan listrik', 'fa-plug'], ['Kenyamanan', 'AC', 'fa-snowflake'],
            ['Kenyamanan', 'Area outdoor', 'fa-tree'], ['Kenyamanan', 'Smoking area', 'fa-smoking'], ['Kenyamanan', 'Live music', 'fa-music'],
            ['Kenyamanan', 'Ruang meeting', 'fa-door-open'], ['Kenyamanan', 'Ramah anak', 'fa-child'], ['Kenyamanan', 'Pet friendly', 'fa-paw'],
            ['Layanan', 'Parkir motor', 'fa-motorcycle'], ['Layanan', 'Parkir mobil', 'fa-car'], ['Layanan', 'Toilet', 'fa-restroom'],
            ['Layanan', 'Mushola', 'fa-mosque'], ['Layanan', 'Akses disabilitas', 'fa-wheelchair'], ['Layanan', 'Delivery', 'fa-truck-fast'],
            ['Pembayaran', 'QRIS', 'fa-qrcode'], ['Pembayaran', 'Kartu debit/kredit', 'fa-credit-card'], ['Pembayaran', 'Tunai', 'fa-money-bill-wave'],
        ] as [$g, $n, $i]) {
            $map[$n] = Fasilitas::create(['Kelompok' => $g, 'Nama_Fasilitas' => $n, 'Ikon' => $i])->Id_Fasilitas;
        }
        return $map;
    }

    private function tujuan(): array
    {
        $map = [];
        // bobot: preferensi (P), rating (R), jarak (J), meja (M); jumlah tiap baris = 1
        foreach ([
            ['Nongkrong', 'Santai bersama teman', 'fa-users',        ['preferensi' => .35, 'rating' => .30, 'jarak' => .20, 'meja' => .15]],
            ['Kerja / Belajar', 'Tenang dan ada colokan', 'fa-laptop', ['preferensi' => .40, 'rating' => .20, 'jarak' => .10, 'meja' => .30]],
            ['Meeting', 'Ruang dan meja cukup', 'fa-handshake',       ['preferensi' => .40, 'rating' => .20, 'jarak' => .15, 'meja' => .25]],
            ['Keluarga', 'Nyaman untuk anak', 'fa-people-roof',       ['preferensi' => .35, 'rating' => .30, 'jarak' => .15, 'meja' => .20]],
            ['Kencan', 'Suasana romantis', 'fa-heart',                ['preferensi' => .40, 'rating' => .35, 'jarak' => .10, 'meja' => .15]],
        ] as [$n, $d, $i, $bobot]) {
            $id = TujuanKunjungan::create(['Nama_Tujuan' => $n, 'Deskripsi' => $d, 'Ikon' => $i])->Id_Tujuan;
            $map[$n] = $id;
            foreach ($bobot as $k => $w) {
                BobotKriteria::create(['Id_Tujuan' => $id, 'Kriteria' => $k, 'Bobot' => $w]);
            }
        }
        return $map;
    }

    private function kategoriMenu(): array
    {
        $map = [];
        foreach (['Kopi', 'Non-Kopi', 'Makanan Berat', 'Camilan'] as $n) {
            $map[$n] = Kategori::create(['Nama_Kategori' => $n])->Id_Kategori;
        }
        return $map;
    }

    private function users(): array
    {
        $ids = [];
        foreach ([['Demo TENO', 'demo', 'demo123'], ['Rani Putri', 'rani', 'rahasia1'], ['Dimas Pratama', 'dimas', 'rahasia1'],
                  ['Sekar Ayu', 'sekar', 'rahasia1'], ['Bagas Wibowo', 'bagas', 'rahasia1'], ['Nadia Rahma', 'nadia', 'rahasia1']] as [$nama, $un, $pw]) {
            $ids[] = User::create(['Nama' => $nama, 'Username' => $un, 'Email' => $un . '@contoh.test', 'Password' => bcrypt($pw)])->Id_User;
        }
        return $ids;
    }

    /* ---------------- ulasan contoh ---------------- */

    private function ulasan(Kafe $kafe, float $mutu, array $users): void
    {
        $teks = [
            5 => ['Tempatnya nyaman banget, kopinya enak dan pelayanannya ramah. Pasti balik lagi.', 'Suasana juara, cocok buat nongkrong lama. Harga sepadan dengan kualitas.', 'Salah satu kafe favorit di Bogor. Menunya enak dan tempatnya bersih.'],
            4 => ['Kopinya enak, tempatnya adem. Kalau weekend agak ramai jadi harus datang lebih awal.', 'Pelayanan cepat dan tempat nyaman. Parkir sedikit terbatas.', 'Menu variatif dan harga masih wajar. Recommended untuk kumpul bareng teman.'],
            3 => ['Standar saja, kopinya oke tapi antrean cukup lama saat ramai.', 'Tempatnya lumayan, hanya saja kurang banyak colokan.'],
            2 => ['Pesanan agak lama datangnya dan tempat terasa penuh.'],
        ];
        $jumlah = mt_rand(5, 9);
        $total = 0;
        for ($i = 0; $i < $jumlah; $i++) {
            $r = max(2, min(5, (int) round($mutu + mt_rand(-10, 10) / 10)));
            $total += $r;
            $isi = $teks[$r][array_rand($teks[$r])];
            $tgl = now()->subDays(mt_rand(3, 220));
            Ulasan::create([
                'Id_Kafe' => $kafe->Id_Kafe, 'Id_User' => $users[$i % count($users)], 'Rating' => $r, 'Isi_Ulasan' => $isi,
                'Ulasan_Harga' => (string) (mt_rand(2, 9) * 10000), 'Tanggal_Ulasan' => $tgl->toDateString(),
                'Waktu_Ulasan' => $tgl->format('H:i:s'), 'Jumlah_Like' => mt_rand(0, 12),
            ]);
        }
        $kafe->update(['Rating_Kafe' => round($total / $jumlah, 1)]);
    }

    /* ---------------- kafe ---------------- */

    /** Jam sama setiap hari: jamSetiap('08:00','22:00'). */
    private function jamSetiap(string $buka, string $tutup): array
    {
        return array_fill_keys([1, 2, 3, 4, 5, 6, 7], [$buka, $tutup]);
    }

    private function menuDasar(string $jenis, string $andalan, int $harga): array
    {
        $kopi = [
            ['Kopi', $andalan, $harga, 'Menu andalan (contoh)', true, null],
            ['Kopi', 'Americano', 18000, null, false, null],
            ['Kopi', 'Cappuccino', 24000, null, false, null],
            ['Non-Kopi', 'Matcha Latte', 26000, null, false, null],
            ['Non-Kopi', 'Teh Lemon', 16000, null, false, null],
            ['Camilan', 'Kentang Goreng', 22000, null, false, null],
            ['Camilan', 'Croissant Butter', 24000, null, false, null],
        ];
        if ($jenis === 'resto') {
            $kopi[] = ['Makanan Berat', 'Nasi Goreng Seafood', 38000, 'Udang, cumi, dan sambal rawit', true, 'images/kafe/nasi-goreng.jpg'];
            $kopi[] = ['Makanan Berat', 'Chicken Rice Bowl', 35000, null, false, null];
        }
        return $kopi;
    }

    private function dataKafe(): array
    {
        $K = 'images/kafe/';
        $D = 'images/kafe-default.svg';
        $dasar = ['WiFi', 'Parkir motor', 'Toilet', 'QRIS', 'Tunai'];

        return [
            [
                'nama' => 'Kopitagram Malabar', 'kategori' => 'Coffee Shop', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.5,
                'alamat' => 'Jl. Malabar Ujung No.1, RT.01/RW.01, Babakan, Bogor Tengah, Kota Bogor 16128',
                'koordinat' => '-6.594874,106.806293', 'berdiri' => '2020-03-01', 'kapasitas' => 60,
                'telepon' => null, 'harga' => [18000, 55000],
                'deskripsi' => 'Coffee shop dengan taman kecil yang asri, cocok untuk ngopi santai.',
                'tentang' => "Kopitagram Malabar menghadirkan kopi dalam bangunan putih bersih yang dikelilingi tanaman hijau. Pengunjung bisa memilih duduk di dalam ruangan ber-AC atau di area depan yang teduh.\nKopi susu gula aren dan manual brew menjadi menu yang paling banyak dipesan.",
                'suasana' => 'Asri, Tenang, Instagramable, Hijau',
                'foto' => [$K . 'kopitagram.jpg', $K . 'kopitagram-gang.jpg'], 'ketFoto' => ['Lorong masuk dengan tanaman hijau'],
                'fasilitas' => array_merge($dasar, ['Colokan listrik', 'AC', 'Area outdoor', 'Mushola', 'Kartu debit/kredit']),
                'tujuan' => ['Nongkrong', 'Kerja / Belajar', 'Kencan'],
                'jam' => $this->jamSetiap('08:00', '23:00'), 'meja' => [18, 9],
                'menu' => $this->menuDasar('kopi', 'Es Kopi Susu Gula Aren', 22000),
            ],
            [
                'nama' => 'Kedai Kopi Uncle Jo', 'kategori' => 'Kedai Kopi', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.1,
                'alamat' => 'Jl. Gedong Sawah 1 No.30A, RT.02/RW.01, Pabaton, Bogor Tengah, Kota Bogor 16121',
                'koordinat' => '-6.594039,106.792458', 'berdiri' => '2019-11-02', 'kapasitas' => 30,
                'telepon' => '+62 811-956-985', 'harga' => [10000, 30000],
                'deskripsi' => 'Kedai kopi merakyat dengan harga bersahabat dan suasana akrab.',
                'tentang' => "Kedai Kopi Uncle Jo adalah kedai sederhana di bangunan lawas dengan pintu hijau yang khas. Harganya ramah di kantong, populer di kalangan mahasiswa dan pekerja.",
                'suasana' => 'Sederhana, Akrab, Merakyat',
                'foto' => [$K . 'unclejo.jpg'], 'ketFoto' => [],
                'fasilitas' => ['WiFi', 'Smoking area', 'Parkir motor', 'Tunai', 'QRIS'],
                'tujuan' => ['Nongkrong'],
                'jam' => $this->jamSetiap('08:00', '21:30'), 'meja' => [8, 5],
                'menu' => [
                    ['Kopi', 'Kopi Hitam', 10000, null, false, null], ['Kopi', 'Kopi Susu Uncle Jo', 14000, null, true, null],
                    ['Non-Kopi', 'Es Teh Manis', 7000, null, false, null], ['Makanan Berat', 'Indomie Telur Kornet', 17000, null, true, null],
                    ['Camilan', 'Pisang Bakar', 13000, null, false, null], ['Camilan', 'Kentang Goreng', 15000, null, false, null],
                ],
            ],
            [
                'nama' => 'Kemenady Coffee & Co-Working Space', 'kategori' => 'Co-working Cafe', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.4,
                'alamat' => 'Jl. Pengadilan No.23B, RT.05/RW.03, Pabaton, Bogor Tengah, Kota Bogor 16121',
                'koordinat' => '-6.591701,106.796042', 'berdiri' => '2021-08-15', 'kapasitas' => 70,
                'telepon' => '+62 881-2922-047', 'harga' => [20000, 60000],
                'deskripsi' => 'Kafe sekaligus ruang kerja bersama dengan meja panjang dan banyak colokan.',
                'tentang' => "Kemenady memadukan kafe dan co-working space. Tersedia meja panjang, colokan di banyak titik, dan ruang meeting kecil untuk kerja tim.",
                'suasana' => 'Modern, Produktif, Tenang',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['Colokan listrik', 'AC', 'Ruang meeting', 'Mushola', 'Kartu debit/kredit']),
                'tujuan' => ['Kerja / Belajar', 'Meeting', 'Nongkrong'],
                'jam' => $this->jamSetiap('08:00', '22:00'), 'meja' => [24, 12],
                'menu' => $this->menuDasar('resto', 'Kopi Susu Kemenady', 24000),
            ],
            [
                'nama' => 'Baked & Brewed Coffee and Kitchen', 'kategori' => 'Kafe & Resto', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.3,
                'alamat' => 'Jl. Salak No.6, RT.05/RW.04, Babakan, Bogor Tengah, Kota Bogor',
                'koordinat' => '-6.592157,106.802284', 'berdiri' => '2018-05-20', 'kapasitas' => 80,
                'telepon' => '+62 812-9872-1166', 'harga' => [25000, 80000],
                'deskripsi' => 'Kafe dan dapur di bangunan kolonial dengan menu sarapan hingga makan malam.',
                'tentang' => "Baked & Brewed menempati bangunan bergaya kolonial dan buka sejak pagi, sehingga cocok untuk sarapan, makan siang, maupun ngopi sore.",
                'suasana' => 'Klasik, Hangat, Keluarga',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Area outdoor', 'Ramah anak', 'Parkir mobil', 'Mushola', 'Kartu debit/kredit']),
                'tujuan' => ['Keluarga', 'Nongkrong', 'Meeting'],
                'jam' => $this->jamSetiap('06:00', '22:00'), 'meja' => [30, 14],
                'menu' => $this->menuDasar('resto', 'Es Kopi Susu Baked', 26000),
            ],
            [
                'nama' => 'Dailydose Coffee & Eatery', 'kategori' => 'Kafe & Resto', 'kecamatan' => 'Bogor Utara', 'mutu' => 4.2,
                'alamat' => 'Jl. Achmad Adnawijaya No.141A, RT.03/RW.16, Tegal Gundil, Bogor Utara, Kota Bogor 16152',
                'koordinat' => '-6.588206,106.81665', 'berdiri' => '2019-02-14', 'kapasitas' => 70,
                'telepon' => '+62 817-0379-3059', 'harga' => [20000, 65000],
                'deskripsi' => 'Kafe dengan menu kopi dan makanan yang lengkap, ramai pada sore dan malam.',
                'tentang' => "Dailydose Coffee & Eatery menyediakan kopi, makanan berat, dan camilan dalam suasana santai. Tempat favorit untuk nongkrong bersama teman sepulang kuliah atau kerja.",
                'suasana' => 'Santai, Ramai, Kekinian',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Colokan listrik', 'Area outdoor', 'Parkir mobil', 'Mushola', 'Kartu debit/kredit']),
                'tujuan' => ['Nongkrong', 'Keluarga', 'Kerja / Belajar'],
                'jam' => $this->jamSetiap('10:00', '22:00'), 'meja' => [26, 7],
                'menu' => $this->menuDasar('resto', 'Dailydose Signature Latte', 25000),
            ],
            [
                'nama' => 'Raindear Coffee & Kitchen', 'kategori' => 'Kafe & Resto', 'kecamatan' => 'Bogor Timur', 'mutu' => 4.4,
                'alamat' => 'Jl. Bina Marga No.7, RT.04/RW.11, Baranangsiang, Bogor Timur, Kota Bogor 16143',
                'koordinat' => '-6.603433,106.810252', 'berdiri' => '2022-01-10', 'kapasitas' => 64,
                'telepon' => '+62 821-1178-9089', 'harga' => [22000, 70000],
                'deskripsi' => 'Kafe dan dapur bernuansa hangat di kawasan Baranangsiang.',
                'tentang' => "Raindear Coffee & Kitchen menawarkan kopi dan hidangan rumahan dalam interior hangat. Letaknya dekat kawasan kafe Bina Marga sehingga mudah dikombinasikan dengan kafe sekitar.",
                'suasana' => 'Hangat, Nyaman, Estetik',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Colokan listrik', 'Ramah anak', 'Kartu debit/kredit']),
                'tujuan' => ['Kencan', 'Nongkrong', 'Keluarga'],
                'jam' => $this->jamSetiap('10:00', '22:00'), 'meja' => [22, 10],
                'menu' => $this->menuDasar('resto', 'Raindear Es Kopi Susu', 24000),
            ],
            [
                'nama' => 'Gerimis Coffee and Space', 'kategori' => 'Coffee Shop', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.3,
                'alamat' => 'Jl. Ciwaringin No.63, RT.02/RW.04, Ciwaringin, Bogor Tengah, Kota Bogor 16129',
                'koordinat' => '-6.585703,106.789496', 'berdiri' => '2021-04-04', 'kapasitas' => 50,
                'telepon' => null, 'harga' => [18000, 50000],
                'deskripsi' => 'Coffee shop dengan ruang luas dan suasana tenang di kawasan Ciwaringin.',
                'tentang' => "Gerimis Coffee and Space menyediakan ruang yang lapang untuk bekerja atau berkumpul. Buka lebih awal pada akhir pekan.",
                'suasana' => 'Tenang, Lapang, Minimalis',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Colokan listrik', 'Area outdoor']),
                'tujuan' => ['Kerja / Belajar', 'Nongkrong'],
                'jam' => [1 => ['10:00', '21:00'], 2 => ['10:00', '21:00'], 3 => ['10:00', '21:00'], 4 => ['10:00', '21:00'],
                          5 => ['10:00', '21:00'], 6 => ['09:00', '22:00'], 7 => ['09:00', '22:00']],
                'meja' => [16, 8],
                'menu' => $this->menuDasar('kopi', 'Es Kopi Gerimis', 22000),
            ],
            [
                'nama' => 'Rumah Seduh Coffee and Kitchen', 'kategori' => 'Kafe & Resto', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.2,
                'alamat' => 'Jl. Sancang No.16, RT.03/RW.07, Babakan, Bogor Tengah, Kota Bogor 16128',
                'koordinat' => '-6.591358,106.807425', 'berdiri' => '2020-09-09', 'kapasitas' => 56,
                'telepon' => '+62 813-8866-4787', 'harga' => [20000, 60000],
                'deskripsi' => 'Rumah bergaya santai yang menyajikan kopi dan masakan dapur.',
                'tentang' => "Rumah Seduh menempati rumah bergaya santai di kawasan Babakan dengan menu kopi dan makanan berat. Buka dari pagi sampai malam setiap hari.",
                'suasana' => 'Rumahan, Santai, Nyaman',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Ramah anak', 'Kartu debit/kredit']),
                'tujuan' => ['Keluarga', 'Nongkrong'],
                'jam' => $this->jamSetiap('08:00', '22:00'), 'meja' => [20, 11],
                'menu' => $this->menuDasar('resto', 'Seduh House Latte', 24000),
            ],
            [
                'nama' => 'Maraca Books and Coffee', 'kategori' => 'Coffee Shop', 'kecamatan' => 'Bogor Tengah', 'mutu' => 4.4,
                'alamat' => 'Jl. Jalak Harupat No.9A, RT.05/RW.04, Babakan, Bogor Tengah, Kota Bogor 16122',
                'koordinat' => '-6.593239,106.802947', 'berdiri' => '2019-06-06', 'kapasitas' => 45,
                'telepon' => '+62 882-1263-8796', 'harga' => [18000, 50000],
                'deskripsi' => 'Kafe buku yang buka sejak pagi, nyaman untuk membaca dan mengerjakan tugas.',
                'tentang' => "Maraca Books and Coffee memadukan rak buku dan kopi. Buka sejak 06.30 sehingga cocok untuk belajar pagi atau ngopi sebelum beraktivitas.",
                'suasana' => 'Tenang, Literasi, Hangat',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Colokan listrik', 'Mushola']),
                'tujuan' => ['Kerja / Belajar', 'Nongkrong', 'Kencan'],
                'jam' => $this->jamSetiap('06:30', '22:00'), 'meja' => [14, 6],
                'menu' => $this->menuDasar('kopi', 'Maraca Kopi Susu', 22000),
            ],
            [
                'nama' => 'Awal Mula Coffee', 'kategori' => 'Coffee Shop', 'kecamatan' => 'Bogor Timur', 'mutu' => 4.3,
                'alamat' => 'Jl. Binamarga II No.5A, RT.04/RW.11, Baranangsiang, Bogor Timur, Kota Bogor 16143',
                'koordinat' => '-6.60438,106.810288', 'berdiri' => '2020-10-10', 'kapasitas' => 40,
                'telepon' => '+62 817-6901-088', 'harga' => [18000, 45000],
                'deskripsi' => 'Coffee shop di kawasan Bina Marga dengan menu kopi yang beragam.',
                'tentang' => "Awal Mula Coffee berada di jajaran kafe Jalan Binamarga II. Tempat ini cocok untuk ngopi santai sambil berpindah-pindah kafe di sekitarnya.",
                'suasana' => 'Santai, Kekinian',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC', 'Colokan listrik']),
                'tujuan' => ['Nongkrong', 'Kerja / Belajar'],
                'jam' => [1 => ['09:00', '21:00'], 2 => ['09:00', '21:00'], 3 => ['09:00', '21:00'], 4 => ['09:00', '21:00'],
                          5 => ['09:00', '22:00'], 6 => ['09:00', '22:00'], 7 => ['09:00', '21:00']],
                'meja' => [12, 5],
                'menu' => $this->menuDasar('kopi', 'Awal Mula Kopi Susu', 22000),
            ],
            [
                'nama' => 'Popolo Coffee', 'kategori' => 'Coffee Shop', 'kecamatan' => 'Bogor Timur', 'mutu' => 4.0,
                'alamat' => 'Jl. Loader No.9, RT.04/RW.11, Baranangsiang, Bogor Timur, Kota Bogor 16143',
                'koordinat' => '-6.605502,106.810707', 'berdiri' => '2017-07-07', 'kapasitas' => 36,
                'telepon' => '+62 251 7545475', 'harga' => [15000, 40000],
                'deskripsi' => 'Coffee shop kecil dengan jam buka siang hari dan tutup pada hari Minggu.',
                'tentang' => "Popolo Coffee buka siang hari dari Senin sampai Sabtu dan libur pada hari Minggu. Tempatnya kecil dan tenang.",
                'suasana' => 'Tenang, Sederhana',
                'foto' => [$D], 'ketFoto' => [],
                'fasilitas' => array_merge($dasar, ['AC']),
                'tujuan' => ['Nongkrong', 'Kerja / Belajar'],
                'jam' => [1 => ['09:00', '20:00'], 2 => ['09:00', '20:00'], 3 => ['09:00', '20:00'], 4 => ['09:00', '20:00'],
                          5 => ['08:00', '20:00'], 6 => ['08:00', '20:00'], 7 => [null, null]],
                'meja' => [9, 4],
                'menu' => $this->menuDasar('kopi', 'Popolo Latte', 20000),
            ],
        ];
    }
}
