@extends('layouts.app')
@section('title', $kafe->Nama_Kafe . ' - TENO')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
@php
    use Carbon\Carbon;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $koord = $kafe->koordinat;
    $hariIni = Carbon::now()->dayOfWeekIso;
    $tahun = $kafe->Tanggal_Berdiri ? Carbon::parse($kafe->Tanggal_Berdiri)->year : null;
    $usia = $tahun ? max(0, now()->year - $tahun) : null;
    $telDigits = preg_replace('/\D+/', '', (string) $kafe->Telepon);
    $waDigits = preg_replace('/\D+/', '', (string) $kafe->WhatsApp);
    if (str_starts_with($waDigits, '0')) $waDigits = '62' . substr($waDigits, 1);
    $ig = ltrim((string) $kafe->Instagram, '@');
    $web = $kafe->Website ? (str_starts_with($kafe->Website, 'http') ? $kafe->Website : 'https://' . $kafe->Website) : null;
    $milikIds = $kafe->fasilitas->pluck('Id_Fasilitas')->all();
    $rute = $koord ? 'https://www.google.com/maps/dir/?api=1&destination=' . $koord[0] . ',' . $koord[1] : null;
    $bintang = fn ($n) => collect(range(1, 5))->map(fn ($i) => $i <= round($n) ? 'fas fa-star text-yellow-400' : 'far fa-star text-gray-300');
    $maksSebaran = max(1, max($sebaran));
    $meja = $kafe->meja;
    $sisa = $meja ? max(0, (int) $meja->Meja_Tersedia) : null;
@endphp

{{-- ================= BREADCRUMB ================= --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 text-sm text-gray-500">
    <a href="{{ route('home') }}" class="hover:text-teal-800">Beranda</a>
    <i class="fas fa-chevron-right text-[10px] mx-2"></i>
    <a href="{{ route('kafe.index') }}" class="hover:text-teal-800">Cari Kafe</a>
    <i class="fas fa-chevron-right text-[10px] mx-2"></i>
    <span class="text-gray-800 font-medium">{{ $kafe->Nama_Kafe }}</span>
</div>

{{-- ================= GALERI ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-4">
    @if ($galeri->count() >= 2)
        <div class="grid grid-cols-4 grid-rows-2 gap-2 h-64 sm:h-96 rounded-2xl overflow-hidden">
            @foreach ($galeri->take(5) as $i => $g)
                <button type="button" data-foto="{{ $i }}"
                        class="relative overflow-hidden group bg-gray-200 {{ $i === 0 ? 'col-span-2 row-span-2' : '' }} {{ $galeri->count() < 5 && $i === 1 ? 'col-span-2 row-span-2' : '' }}">
                    <img src="{{ $g['url'] }}" alt="{{ $g['ket'] }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    @if ($i === 4 && $galeri->count() > 5)
                        <span class="absolute inset-0 bg-black/55 text-white font-semibold grid place-items-center">+{{ $galeri->count() - 5 }} foto</span>
                    @endif
                </button>
            @endforeach
        </div>
    @else
        <button type="button" data-foto="0" class="block w-full h-64 sm:h-96 rounded-2xl overflow-hidden bg-gray-200 group">
            <img src="{{ $galeri[0]['url'] ?? asset('images/kafe-default.svg') }}" alt="{{ $kafe->Nama_Kafe }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
        </button>
    @endif
</section>

{{-- ================= JUDUL ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                @if ($kafe->kategori)
                    <span class="bg-teal-800 text-white px-3 py-1 rounded-full">{{ $kafe->kategori->Nama_Kategori }}</span>
                @endif
                @if ($statusBuka['buka'] !== null)
                    <span class="px-3 py-1 rounded-full bg-white shadow-sm {{ $statusBuka['buka'] ? 'text-emerald-700' : 'text-red-600' }}">
                        <span class="inline-block w-1.5 h-1.5 rounded-full mr-1 align-middle {{ $statusBuka['buka'] ? 'bg-emerald-500' : 'bg-red-500' }}"></span>{{ $statusBuka['teks'] }}
                    </span>
                @endif
            </div>
            <h1 class="mt-3 text-3xl sm:text-4xl font-bold">{{ $kafe->Nama_Kafe }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-gray-600">
                <a href="#ulasan" class="flex items-center gap-1.5 hover:text-teal-800">
                    <span class="text-xl font-bold text-green-600">{{ $rataRating ? number_format($rataRating, 1) : '-' }}</span>
                    <span class="text-xs">@foreach ($bintang($rataRating ?? 0) as $c)<i class="{{ $c }}"></i>@endforeach</span>
                    <span class="text-sm">({{ $jumlahUlasan }} ulasan)</span>
                </a>
                @if ($kafe->Kecamatan)<span class="text-sm"><i class="fas fa-location-dot mr-1 text-teal-800"></i>{{ $kafe->Kecamatan }}, Bogor</span>@endif
                @if ($jarak !== null)<span class="text-sm"><i class="fas fa-route mr-1 text-teal-800"></i>{{ \App\Services\PencarianKafe::labelJarak($jarak) }} dari lokasimu</span>@endif
            </div>
        </div>

        <div class="flex gap-2">
            <button type="button" data-fav="{{ $kafe->Id_Kafe }}" aria-pressed="{{ $sudahFavorit ? 'true' : 'false' }}"
                    class="flex items-center gap-2 bg-white px-4 py-2.5 rounded-lg shadow-sm font-medium transition hover:text-red-500 {{ $sudahFavorit ? 'text-red-500' : 'text-gray-500' }}">
                <i class="fas fa-heart"></i><span data-fav-label>{{ $sudahFavorit ? 'Tersimpan' : 'Simpan' }}</span>
            </button>
            <button type="button" id="btnBagikan" class="flex items-center gap-2 bg-white px-4 py-2.5 rounded-lg shadow-sm font-medium text-gray-600 hover:text-teal-800 transition">
                <i class="fas fa-share-nodes"></i><span>Bagikan</span>
            </button>
        </div>
    </div>
</section>

{{-- ================= NAV BAGIAN ================= --}}
<nav class="sticky top-16 z-40 bg-gray-100/95 backdrop-blur mt-6 border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex gap-1 overflow-x-auto no-scrollbar text-sm font-semibold">
        @foreach (['tentang' => 'Tentang', 'fasilitas' => 'Fasilitas', 'jam' => 'Jam Buka', 'menu' => 'Menu', 'ulasan' => 'Ulasan', 'lokasi' => 'Lokasi'] as $id => $label)
            <a href="#{{ $id }}" data-spy="{{ $id }}" class="px-4 py-3.5 whitespace-nowrap text-gray-600 border-b-2 border-transparent hover:text-teal-800">{{ $label }}</a>
        @endforeach
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 sm:px-6 mt-8 lg:grid lg:grid-cols-[1fr_21rem] lg:gap-8 items-start">

    {{-- ====================== KOLOM UTAMA ====================== --}}
    <div class="space-y-8 min-w-0">

        {{-- ---- TENTANG ---- --}}
        <section id="tentang" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <h2 class="text-xl font-bold mb-3">Tentang kafe</h2>
            <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $kafe->Tentang_Kafe ?: $kafe->Deskripsi_Kafe }}</p>

            <dl class="mt-5 grid sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">
                @if ($tahun)
                    <div class="flex gap-3"><dt class="w-28 text-gray-500 shrink-0">Berdiri sejak</dt><dd class="font-medium">{{ $tahun }} @if($usia !== null)<span class="text-gray-500 font-normal">({{ $usia }} tahun)</span>@endif</dd></div>
                @endif
                @if ($kafe->Kapasitas_Kafe)
                    <div class="flex gap-3"><dt class="w-28 text-gray-500 shrink-0">Kapasitas</dt><dd class="font-medium">{{ $kafe->Kapasitas_Kafe }} orang</dd></div>
                @endif
                @if ($kafe->kisaran_harga)
                    <div class="flex gap-3"><dt class="w-28 text-gray-500 shrink-0">Harga per orang</dt><dd class="font-medium">{{ $kafe->kisaran_harga }}</dd></div>
                @endif
                @if ($kafe->kategori)
                    <div class="flex gap-3"><dt class="w-28 text-gray-500 shrink-0">Jenis</dt><dd class="font-medium">{{ $kafe->kategori->Nama_Kategori }}</dd></div>
                @endif
            </dl>

            @if ($kafe->Suasana)
                <div class="mt-5">
                    <p class="text-sm font-semibold mb-2">Suasana</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (array_filter(array_map('trim', explode(',', $kafe->Suasana))) as $s)
                            <span class="text-sm bg-gray-100 text-gray-700 px-3 py-1 rounded-full">{{ $s }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($kafe->tujuan->isNotEmpty())
                <div class="mt-5">
                    <p class="text-sm font-semibold mb-2">Cocok untuk</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($kafe->tujuan as $t)
                            <a href="{{ route('kafe.index', ['tujuan' => $t->Id_Tujuan, 'kirim' => 1]) }}"
                               class="text-sm bg-teal-800 text-white px-3 py-1 rounded-full hover:bg-teal-700 transition">
                                <i class="fas {{ $t->Ikon ?: 'fa-mug-hot' }} mr-1 text-yellow-400 text-xs"></i>{{ $t->Nama_Tujuan }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($menuAndalan->isNotEmpty())
                <div class="mt-6">
                    <p class="text-sm font-semibold mb-2">Menu andalan</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach ($menuAndalan as $m)
                            <a href="#menu" class="bg-gray-50 rounded-lg p-3 hover:bg-gray-100 transition">
                                <p class="text-sm font-semibold leading-snug">{{ $m->Nama_Menu }}</p>
                                <p class="text-xs text-teal-800 font-semibold mt-1">{{ $rp($m->Harga) }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- ---- FASILITAS ---- --}}
        <section id="fasilitas" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="text-xl font-bold">Fasilitas</h2>
                <span class="text-sm text-gray-500">{{ count($milikIds) }} tersedia</span>
            </div>
            <div class="space-y-5">
                @foreach ($semuaFasilitas as $kelompok => $daftar)
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400 mb-2">{{ $kelompok }}</p>
                        <ul class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2.5 text-sm">
                            @foreach ($daftar as $fs)
                                @php $ada = in_array($fs->Id_Fasilitas, $milikIds); @endphp
                                <li class="flex items-center gap-2 {{ $ada ? 'text-gray-800' : 'text-gray-400' }}">
                                    <span class="w-7 h-7 rounded-full grid place-items-center text-xs shrink-0 {{ $ada ? 'bg-teal-800 text-white' : 'bg-gray-100 text-gray-400' }}">
                                        <i class="fas {{ $fs->Ikon ?: 'fa-check' }}"></i>
                                    </span>
                                    <span class="{{ $ada ? '' : 'line-through' }}">{{ $fs->Nama_Fasilitas }}</span>
                                    <span class="sr-only">{{ $ada ? 'tersedia' : 'tidak tersedia' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ---- JAM OPERASIONAL ---- --}}
        <section id="jam" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="text-xl font-bold">Jam operasional</h2>
                @if ($statusBuka['buka'] !== null)
                    <span class="text-sm font-semibold {{ $statusBuka['buka'] ? 'text-emerald-700' : 'text-red-600' }}">{{ $statusBuka['teks'] }}</span>
                @endif
            </div>
            @if ($kafe->jam->isEmpty())
                <p class="text-gray-500 text-sm">Jam operasional belum tersedia.</p>
            @else
                <ul class="divide-y text-sm">
                    @foreach (\App\Models\Kafe::HARI as $no => $nama)
                        @php $j = $kafe->jam->firstWhere('Hari', $no); @endphp
                        <li class="flex justify-between py-2.5 {{ $no === $hariIni ? 'font-bold text-teal-800 bg-emerald-50 -mx-3 px-3 rounded-lg' : '' }}">
                            <span>{{ $nama }} @if($no === $hariIni)<span class="ml-1 text-[11px] font-semibold bg-teal-800 text-white rounded-full px-2 py-0.5">Hari ini</span>@endif</span>
                            <span>
                                @if (! $j || $j->Libur || ! $j->Jam_Buka) <span class="text-red-600">Tutup</span>
                                @else {{ $j->bukaLabel() }} - {{ $j->tutupLabel() }}@if($j->melewatiTengahMalam()) <span class="text-xs font-normal text-gray-500">(+1 hari)</span>@endif
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ---- MENU ---- --}}
        <section id="menu" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-xl font-bold">Menu</h2>
                @if ($menuGrup->isNotEmpty())
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input id="cariMenu" type="search" placeholder="Cari menu..." class="pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                @endif
            </div>

            @forelse ($menuGrup as $kategori => $daftar)
                <div class="mb-6 last:mb-0" data-grup-menu>
                    <h3 class="text-sm font-bold text-teal-800 mb-3">{{ $kategori }}</h3>
                    <ul class="grid sm:grid-cols-2 gap-3">
                        @foreach ($daftar as $m)
                            <li data-menu="{{ strtolower($m->Nama_Menu . ' ' . $m->Deskripsi_Menu) }}" class="flex gap-3 border rounded-lg p-3">
                                @if ($m->Foto_Menu)
                                    <img src="{{ asset($m->Foto_Menu) }}" alt="{{ $m->Nama_Menu }}" loading="lazy" class="w-16 h-16 rounded-lg object-cover shrink-0">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-semibold text-sm leading-snug">{{ $m->Nama_Menu }}</p>
                                        <p class="text-sm font-bold text-gray-800 shrink-0">{{ $rp($m->Harga) }}</p>
                                    </div>
                                    @if ($m->Deskripsi_Menu)<p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $m->Deskripsi_Menu }}</p>@endif
                                    @if ($m->Menu_Andalan)<span class="inline-block mt-1.5 text-[10px] font-semibold bg-yellow-400 text-gray-900 rounded-full px-2 py-0.5"><i class="fas fa-fire mr-0.5"></i>Andalan</span>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-gray-500 text-sm">Menu belum tersedia.</p>
            @endforelse
            <p id="menuKosong" class="hidden text-sm text-gray-500">Menu tidak ditemukan.</p>
        </section>

        {{-- ---- ULASAN ---- --}}
        <section id="ulasan" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <h2 class="text-xl font-bold mb-4">Penilaian dan ulasan</h2>

            <div class="grid sm:grid-cols-[10rem_1fr] gap-6 items-center">
                <div class="text-center sm:border-r sm:pr-6">
                    <p class="text-5xl font-bold text-green-500">{{ $rataRating ? number_format($rataRating, 1) : '-' }}</p>
                    <p class="text-xs text-gray-500">dari 5,0</p>
                    <p class="mt-1 text-sm">@foreach ($bintang($rataRating ?? 0) as $c)<i class="{{ $c }}"></i>@endforeach</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $jumlahUlasan > 0 ? $jumlahUlasan . ' ulasan' : 'Belum ada ulasan' }}</p>
                </div>
                <div class="space-y-1.5">
                    @foreach ($sebaran as $b => $n)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-8 text-gray-600">{{ $b }} <i class="fas fa-star text-yellow-400 text-xs"></i></span>
                            <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-green-500 rounded-full" style="width: {{ round($n / $maksSebaran * 100) }}%"></div></div>
                            <span class="w-6 text-right text-gray-500">{{ $n }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($ulasan->isNotEmpty())
                <ul class="mt-6 divide-y">
                    @foreach ($ulasan as $u)
                        <li class="py-5">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-full bg-teal-800 text-white grid place-items-center font-bold shrink-0">{{ strtoupper(mb_substr($u->user->name ?? '?', 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm truncate">{{ $u->user->name ?? 'Pengguna' }}</p>
                                    <p class="text-xs text-gray-500">{{ $u->Tanggal_Ulasan ? Carbon::parse($u->Tanggal_Ulasan)->translatedFormat('d F Y') : '' }}</p>
                                </div>
                                <span class="ml-auto text-sm font-bold text-green-600"><i class="fas fa-star text-yellow-400 text-xs mr-1"></i>{{ number_format($u->Rating, 1) }}</span>
                            </div>
                            <p class="mt-3 text-gray-700 text-sm leading-relaxed">{{ $u->Isi_Ulasan }}</p>
                            @if (is_numeric($u->Ulasan_Harga) && $u->Ulasan_Harga > 0)
                                <p class="mt-2 text-xs text-gray-500"><i class="fas fa-wallet mr-1"></i>Pengeluaran sekitar {{ $rp($u->Ulasan_Harga) }} per orang</p>
                            @endif
                            @if ($u->Foto)
                                <img src="{{ asset($u->Foto) }}" alt="Foto ulasan" loading="lazy" class="mt-3 h-28 rounded-lg object-cover">
                            @endif
                            @if ($u->Komentar_Pemilik)
                                <div class="mt-3 bg-gray-50 border-l-4 border-emerald-600 rounded-r-lg p-3 text-sm">
                                    <p class="font-semibold text-xs text-teal-800 mb-0.5">Tanggapan pemilik</p>
                                    <p class="text-gray-700">{{ $u->Komentar_Pemilik }}</p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($urlLihatUlasan || $urlUlasan)
                <div class="mt-4 flex flex-wrap gap-3">
                    @if ($urlLihatUlasan)<a href="{{ $urlLihatUlasan }}" class="bg-gray-800 text-white px-5 py-2.5 rounded-lg hover:bg-gray-700 transition text-sm font-medium">Lihat semua ulasan</a>@endif
                    @if ($urlUlasan)<a href="{{ $urlUlasan }}" class="border border-gray-800 text-gray-800 px-5 py-2.5 rounded-lg hover:bg-gray-800 hover:text-white transition text-sm font-medium">Berikan ulasan</a>@endif
                </div>
            @endif
        </section>

        {{-- ---- LOKASI ---- --}}
        <section id="lokasi" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-32">
            <h2 class="text-xl font-bold mb-4">Lokasi dan kontak</h2>
            @if ($koord)
                <div id="map" class="rounded-xl border h-72 sm:h-80"></div>
            @endif
            <div class="mt-4 grid sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="font-semibold mb-1">Alamat</p>
                    <p class="text-gray-700">{{ $kafe->Lokasi_Kafe ?: 'Alamat belum tersedia' }}</p>
                    @if ($rute)
                        <a href="{{ $rute }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-3 bg-gray-800 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition font-medium">
                            <i class="fas fa-diamond-turn-right"></i> Dapatkan rute
                        </a>
                    @endif
                </div>
                <div class="space-y-2">
                    <p class="font-semibold mb-1">Kontak</p>
                    @if ($kafe->Telepon)<p><i class="fas fa-phone w-5 text-teal-800"></i><a href="tel:{{ $telDigits }}" class="hover:underline">{{ $kafe->Telepon }}</a></p>@endif
                    @if ($waDigits)<p><i class="fab fa-whatsapp w-5 text-teal-800"></i><a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="hover:underline">{{ $kafe->WhatsApp }}</a></p>@endif
                    @if ($ig)<p><i class="fab fa-instagram w-5 text-teal-800"></i><a href="https://instagram.com/{{ $ig }}" target="_blank" rel="noopener" class="hover:underline">&#64;{{ $ig }}</a></p>@endif
                    @if ($web)<p><i class="fas fa-globe w-5 text-teal-800"></i><a href="{{ $web }}" target="_blank" rel="noopener" class="hover:underline break-all">{{ $kafe->Website }}</a></p>@endif
                    @if (! $kafe->Telepon && ! $waDigits && ! $ig && ! $web)<p class="text-gray-500">Kontak belum tersedia.</p>@endif
                </div>
            </div>
        </section>
    </div>

    {{-- ====================== SIDEBAR ====================== --}}
    <aside class="mt-8 lg:mt-0 lg:sticky lg:top-36 space-y-4">
        <div class="bg-white rounded-xl shadow-md p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold text-green-500">{{ $rataRating ? number_format($rataRating, 1) : '-' }}<span class="text-sm text-gray-500 font-normal"> / 5,0</span></p>
                    <p class="text-xs text-gray-500">{{ $jumlahUlasan }} ulasan</p>
                </div>
                @if ($statusBuka['buka'] !== null)
                    <span class="text-xs font-semibold px-3 py-1.5 rounded-full {{ $statusBuka['buka'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600' }}">{{ $statusBuka['buka'] ? 'Buka' : 'Tutup' }}</span>
                @endif
            </div>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-clock w-5 text-teal-800"></i>Hari ini</dt>
                    <dd class="font-medium text-right">
                        @php $jh = $kafe->jamHariIni(); @endphp
                        @if ($jh && ! $jh->Libur && $jh->Jam_Buka) {{ $jh->bukaLabel() }} - {{ $jh->tutupLabel() }} @else Tutup @endif
                    </dd></div>
                @if ($kafe->kisaran_harga)
                    <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-wallet w-5 text-teal-800"></i>Harga</dt><dd class="font-medium text-right">{{ $kafe->kisaran_harga }}</dd></div>
                @endif
                @if ($kafe->Kapasitas_Kafe)
                    <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-users w-5 text-teal-800"></i>Kapasitas</dt><dd class="font-medium">{{ $kafe->Kapasitas_Kafe }} orang</dd></div>
                @endif
            </dl>

            @if ($meja && $meja->Total_Meja > 0)
                <div class="mt-4">
                    <div class="flex justify-between text-xs mb-1.5">
                        <span class="text-gray-500"><i class="fas fa-chair mr-1 text-teal-800"></i>Ketersediaan meja</span>
                        <span class="font-semibold {{ $sisa > 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $sisa > 0 ? $sisa . ' dari ' . $meja->Total_Meja . ' kosong' : 'Penuh' }}</span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full rounded-full {{ $sisa > 0 ? 'bg-emerald-600' : 'bg-red-500' }}" style="width: {{ round($meja->rasio() * 100) }}%"></div></div>
                </div>
            @endif

            <div class="mt-5 space-y-2.5">
                @if ($urlReservasi)
                    <a href="{{ $urlReservasi }}" class="block text-center bg-gray-800 text-white py-3 rounded-lg font-semibold hover:bg-gray-700 transition"><i class="fas fa-calendar-check mr-2"></i>Reservasi Sekarang</a>
                @endif
                @if ($rute)
                    <a href="{{ $rute }}" target="_blank" rel="noopener" class="block text-center border border-gray-800 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-800 hover:text-white transition"><i class="fas fa-diamond-turn-right mr-2"></i>Rute ke sini</a>
                @endif
                @if ($waDigits)
                    <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="block text-center bg-emerald-600 text-white py-3 rounded-lg font-semibold hover:bg-emerald-700 transition"><i class="fab fa-whatsapp mr-2"></i>Hubungi via WhatsApp</a>
                @endif
            </div>
        </div>

        @if ($slots->isNotEmpty())
            <div id="reservasi" class="bg-white rounded-xl shadow-md p-5 scroll-mt-32">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-bold"><i class="fas fa-calendar-check mr-2 text-teal-800"></i>Reservasi meja</h2>
                    <span class="text-[11px] font-semibold bg-yellow-400 text-gray-900 rounded-full px-2 py-0.5">DP 30%</span>
                </div>
                <form method="GET" action="{{ route('kafe.show', $kafe->Id_Kafe) }}#reservasi" class="mt-3">
                    @if ($lat !== null)<input type="hidden" name="lat" value="{{ $lat }}"><input type="hidden" name="lng" value="{{ $lng }}">@endif
                    <label for="tglReservasi" class="text-xs text-gray-500">Tanggal</label>
                    <input id="tglReservasi" type="date" name="tanggal" value="{{ $tanggalReservasi }}" min="{{ now()->toDateString() }}"
                           onchange="this.form.submit()"
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </form>
                <ul class="mt-3 grid grid-cols-2 gap-2 text-sm">
                    @foreach ($slots as $s)
                        @php $penuh = $s->sisa_meja < 1; @endphp
                        <li class="rounded-lg border px-3 py-2 {{ $penuh ? 'bg-gray-50 border-gray-200' : 'border-emerald-200 bg-emerald-50/50' }}">
                            <p class="font-semibold">{{ $s->label }}</p>
                            <p class="text-xs {{ $s->tutup ? 'text-gray-500' : ($penuh ? 'text-red-600' : 'text-emerald-700') }}">{{ $s->tutup ? 'Ditutup' : ($penuh ? 'Penuh · waiting list' : 'Sisa ' . $s->sisa_meja . ' meja') }}</p>
                        </li>
                    @endforeach
                </ul>
                @if ($urlReservasi)
                    <a href="{{ $urlReservasi }}" class="mt-4 block text-center bg-gray-800 text-white py-2.5 rounded-lg font-semibold hover:bg-gray-700 transition">Pilih slot dan menu</a>
                    @guest<p class="mt-2 text-xs text-gray-500 text-center">Kamu akan diminta masuk terlebih dahulu.</p>@endguest
                @else
                    <p class="mt-3 text-xs text-gray-500">Akun pemilik kafe tidak dapat membuat reservasi.</p>
                @endif
            </div>
        @endif
    </aside>
</div>

{{-- ================= KAFE SERUPA ================= --}}
@if ($serupa->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14">
    <h2 class="text-2xl font-bold mb-5">Kafe serupa</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($serupa as $k)
            @include('partials.kartu-kafe', ['k' => $k, 'favoritIds' => $sudahFavorit ? [$kafe->Id_Kafe] : []])
        @endforeach
    </div>
</section>
@endif

{{-- ================= LIGHTBOX ================= --}}
<div id="lightbox" class="fixed inset-0 z-[80] hidden bg-black/90 items-center justify-center p-4">
    <button id="lbTutup" type="button" class="absolute top-4 right-5 text-white text-3xl" aria-label="Tutup"><i class="fas fa-xmark"></i></button>
    <button id="lbPrev" type="button" class="absolute left-3 sm:left-6 text-white text-3xl p-3" aria-label="Foto sebelumnya"><i class="fas fa-chevron-left"></i></button>
    <figure class="max-w-5xl w-full text-center">
        <img id="lbImg" src="" alt="" class="max-h-[80vh] mx-auto rounded-lg object-contain">
        <figcaption id="lbKet" class="text-white/80 text-sm mt-3"></figcaption>
    </figure>
    <button id="lbNext" type="button" class="absolute right-3 sm:right-6 text-white text-3xl p-3" aria-label="Foto berikutnya"><i class="fas fa-chevron-right"></i></button>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    // ---- peta ----
    @if ($koord)
    const map = L.map('map', { scrollWheelZoom: false }).setView([{{ $koord[0] }}, {{ $koord[1] }}], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.marker([{{ $koord[0] }}, {{ $koord[1] }}], { icon: L.divIcon({ className: '', iconSize: [36, 36], iconAnchor: [18, 36], popupAnchor: [0, -32],
        html: '<div style="width:36px;height:36px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:grid;place-items:center;background:#115e59;border:3px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,.3)"><i class="fas fa-mug-hot" style="transform:rotate(45deg);color:#facc15;font-size:13px"></i></div>' }) }).addTo(map).bindPopup(@json('<strong>' . e($kafe->Nama_Kafe) . '</strong>')).openPopup();
    @if ($lat !== null)
    L.circleMarker([{{ $lat }}, {{ $lng }}], { radius: 8, color: '#0f766e', fillColor: '#10b981', fillOpacity: .9 }).addTo(map).bindTooltip('Lokasimu');
    @endif
    setTimeout(() => map.invalidateSize(), 300);
    @endif

    // ---- lightbox ----
    const foto = @json($galeri->values());
    const lb = document.getElementById('lightbox'), img = document.getElementById('lbImg'), ket = document.getElementById('lbKet');
    let idx = 0;
    const tampil = (i) => { idx = (i + foto.length) % foto.length; img.src = foto[idx].url; img.alt = foto[idx].ket; ket.textContent = foto[idx].ket + ' (' + (idx + 1) + '/' + foto.length + ')'; };
    const buka = (i) => { if (!foto.length) return; tampil(i); lb.classList.remove('hidden'); lb.classList.add('flex'); };
    const tutup = () => { lb.classList.add('hidden'); lb.classList.remove('flex'); };
    document.querySelectorAll('[data-foto]').forEach(b => b.addEventListener('click', () => buka(+b.dataset.foto)));
    document.getElementById('lbTutup').addEventListener('click', tutup);
    document.getElementById('lbPrev').addEventListener('click', () => tampil(idx - 1));
    document.getElementById('lbNext').addEventListener('click', () => tampil(idx + 1));
    lb.addEventListener('click', (e) => { if (e.target === lb) tutup(); });
    document.addEventListener('keydown', (e) => {
        if (lb.classList.contains('hidden')) return;
        if (e.key === 'Escape') tutup(); if (e.key === 'ArrowLeft') tampil(idx - 1); if (e.key === 'ArrowRight') tampil(idx + 1);
    });

    // ---- bagikan ----
    document.getElementById('btnBagikan').addEventListener('click', async () => {
        const data = { title: @json($kafe->Nama_Kafe), url: location.origin + location.pathname };
        if (navigator.share) { try { await navigator.share(data); } catch (e) {} return; }
        try { await navigator.clipboard.writeText(data.url); window.toast('Tautan disalin'); } catch (e) { window.toast('Gagal menyalin tautan', false); }
    });

    // ---- cari menu ----
    const cari = document.getElementById('cariMenu');
    if (cari) cari.addEventListener('input', () => {
        const kata = cari.value.trim().toLowerCase();
        let ada = 0;
        document.querySelectorAll('[data-grup-menu]').forEach(g => {
            let n = 0;
            g.querySelectorAll('[data-menu]').forEach(li => { const cocok = li.dataset.menu.includes(kata); li.classList.toggle('hidden', !cocok); if (cocok) n++; });
            g.classList.toggle('hidden', n === 0); ada += n;
        });
        document.getElementById('menuKosong').classList.toggle('hidden', ada > 0);
    });

    // ---- sorot tab bagian yang sedang dilihat ----
    const links = document.querySelectorAll('[data-spy]');
    const io = new IntersectionObserver((es) => es.forEach(en => {
        if (!en.isIntersecting) return;
        links.forEach(l => { const on = l.dataset.spy === en.target.id; l.classList.toggle('text-teal-800', on); l.classList.toggle('border-teal-800', on); l.classList.toggle('border-transparent', !on); l.classList.toggle('text-gray-600', !on); });
    }), { rootMargin: '-30% 0px -60% 0px' });
    links.forEach(l => { const s = document.getElementById(l.dataset.spy); if (s) io.observe(s); });
})();
</script>
@endpush
