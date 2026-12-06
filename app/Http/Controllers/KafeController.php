<?php

namespace App\Http\Controllers;

use App\Models\Fasilitas;
use App\Models\Favorit;
use App\Models\Kafe;
use App\Models\KategoriKafe;
use App\Models\TujuanKunjungan;
use App\Models\Ulasan;
use App\Services\PencarianKafe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class KafeController extends Controller
{
    public function __construct(private PencarianKafe $pencarian)
    {
    }

    /** Opsi filter yang dipakai bersama halaman pencarian dan peta. */
    public static function opsiFilter(): array
    {
        return [
            'kategoriList'  => KategoriKafe::orderBy('Id_Kategori_Kafe')->get(),
            'kecamatanList' => Kafe::aktif()->whereNotNull('Kecamatan')->distinct()->orderBy('Kecamatan')->pluck('Kecamatan'),
            'fasilitasGrup' => Fasilitas::orderBy('Id_Fasilitas')->get()->groupBy('Kelompok'),
            'tujuanList'    => TujuanKunjungan::orderBy('Id_Tujuan')->get(),
            'budgetList'    => PencarianKafe::BUDGET,
            'jarakList'     => PencarianKafe::JARAK,
            'urutList'      => PencarianKafe::URUTAN,
        ];
    }

    public function index(Request $request)
    {
        $f = $this->pencarian->bersihkan($request->query());
        $hasil = $this->pencarian->cari($f);

        // simpan preferensi + hasil rekomendasi pengguna yang login (halaman pertama saja)
        if (Auth::check() && $f['page'] === 1 && $this->pencarian->adaPreferensi($f)) {
            $this->pencarian->simpan(Auth::id(), $f, $hasil);
        }

        $query = collect($request->query())->except('page')->all();
        $halaman = $this->pencarian->paginasi($hasil, $f['page'], route('kafe.index'), $query);

        return view('kafe.index', array_merge(self::opsiFilter(), [
            'f'            => $f,
            'total'        => $hasil->count(),
            'kafe'         => $halaman,
            'jumlahAktif'  => $this->pencarian->jumlahAktif($f),
            'adaPreferensi' => $this->pencarian->adaPreferensi($f),
            'bobot'        => $this->pencarian->bobot($f['tujuan']),
            'favoritIds'   => $this->favoritIds(),
        ]));
    }

    public function show(Request $request, $id)
    {
        $kafe = Kafe::aktif()
            ->with(['kategori', 'fasilitas', 'tujuan', 'foto', 'jam', 'meja'])
            ->findOrFail($id);

        // ----- ulasan: ringkasan, sebaran bintang, dan ulasan terbaru -----
        $ulasanAll = Ulasan::where('Id_Kafe', $kafe->Id_Kafe);
        $jumlahUlasan = (clone $ulasanAll)->count();
        $rataRating = $jumlahUlasan ? round((clone $ulasanAll)->avg('Rating'), 1) : $kafe->Rating_Kafe;
        $sebaran = [];
        foreach ([5, 4, 3, 2, 1] as $b) {
            $sebaran[$b] = (clone $ulasanAll)->where('Rating', '>=', $b - 0.5)->where('Rating', '<', $b + 0.5)->count();
        }
        $ulasan = (clone $ulasanAll)->with('user')
            ->orderByDesc('Tanggal_Ulasan')->orderByDesc('Waktu_Ulasan')->limit(6)->get();

        // ----- menu per kategori -----
        $menu = $kafe->menu()->with('kategori')->orderBy('Id_Kategori')->orderByDesc('Menu_Andalan')->orderBy('Nama_Menu')->get();
        $menuGrup = $menu->groupBy(fn ($m) => $m->kategori->Nama_Kategori ?? ($m->Jenis_Menu ?: 'Lainnya'));
        $menuAndalan = $menu->where('Menu_Andalan', true)->take(4);

        // ----- galeri: foto utama + foto tambahan -----
        $galeri = collect();
        if ($kafe->Foto_Kafe) {
            $galeri->push(['url' => asset($kafe->Foto_Kafe), 'ket' => $kafe->Nama_Kafe]);
        }
        foreach ($kafe->foto as $ft) {
            $galeri->push(['url' => asset($ft->Foto), 'ket' => $ft->Keterangan ?: $kafe->Nama_Kafe]);
        }
        $galeri = $galeri->unique('url')->values();

        // ----- jarak dari pengguna -----
        $f = $this->pencarian->bersihkan($request->query());
        $jarak = null;
        if ($f['lat'] !== null && ($c = $kafe->koordinat)) {
            $jarak = (int) round(PencarianKafe::haversine($f['lat'], $f['lng'], $c[0], $c[1]));
        }

        // ----- kafe serupa -----
        $serupa = Kafe::aktif()->with(['kategori', 'jam'])->withCount('slots')
            ->where('Id_Kafe', '!=', $kafe->Id_Kafe)
            ->when($kafe->Id_Kategori_Kafe, fn ($q) => $q->where('Id_Kategori_Kafe', $kafe->Id_Kategori_Kafe))
            ->orderByDesc('Rating_Kafe')->limit(3)->get();

        $statusBuka = $kafe->statusBuka();

        // ----- reservasi: slot waktu dan sisa meja pada tanggal terpilih -----
        $tanggalReservasi = $this->tanggalReservasi($request->query('tanggal'));
        $slots = $kafe->slots()->orderBy('Jam_Mulai')->get()->each(function ($s) use ($tanggalReservasi) {
            $s->siapkanTampilan($tanggalReservasi);
            // Slot ditutup untuk reservasi baru mulai 60 menit sebelum dimulai
            $s->tutup = now()->gte($s->mulaiPada($tanggalReservasi)->subMinutes(\App\Services\ReservasiService::BATAS_VERIFIKASI_MENIT));
        });
        $bolehReservasi = $slots->isNotEmpty() && ! (Auth::user()?->isPemilik());

        return view('kafe.show', [
            'kafe'         => $kafe,
            'galeri'       => $galeri,
            'jumlahUlasan' => $jumlahUlasan,
            'rataRating'   => $rataRating,
            'sebaran'      => $sebaran,
            'ulasan'       => $ulasan,
            'menuGrup'     => $menuGrup,
            'menuAndalan'  => $menuAndalan,
            'fasilitasGrup' => $kafe->fasilitas->groupBy('Kelompok'),
            'semuaFasilitas' => Fasilitas::orderBy('Id_Fasilitas')->get()->groupBy('Kelompok'),
            'jarak'        => $jarak,
            'serupa'       => $serupa,
            'statusBuka'   => $statusBuka,
            'sudahFavorit' => in_array($kafe->Id_Kafe, $this->favoritIds()),
            'lat'          => $f['lat'],
            'lng'          => $f['lng'],
            // tombol modul lain hanya tampil bila rutenya tersedia (saat digabung)
            'urlUlasan'    => Route::has('ulasan.create') ? route('ulasan.create', $kafe->Id_Kafe) : null,
            'urlLihatUlasan' => Route::has('ulasan.index') ? route('ulasan.index', $kafe->Id_Kafe) : null,
            'urlReservasi' => $bolehReservasi ? route('reservasi.create', ['kafe' => $kafe->Id_Kafe, 'tanggal' => $tanggalReservasi]) : null,
            'slots'        => $slots,
            'tanggalReservasi' => $tanggalReservasi,
        ]);
    }

    /** Tanggal reservasi yang valid (hari ini atau setelahnya), bawaan besok. */
    public static function tanggalReservasi(?string $input): string
    {
        try {
            $t = $input ? \Carbon\Carbon::parse($input)->startOfDay() : null;
        } catch (\Throwable) {
            $t = null;
        }
        return ($t && $t->gte(now()->startOfDay()) ? $t : now()->addDay())->toDateString();
    }

    private function favoritIds(): array
    {
        return Auth::check()
            ? Favorit::where('Id_User', Auth::id())->pluck('Id_Kafe')->all()
            : [];
    }
}
