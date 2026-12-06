@extends('layouts.app')
@section('title', 'TENO - Cari Tempat Nongkrong Favoritmu di Bogor')

@section('content')

{{-- ================= HERO ================= --}}
<section class="relative bg-cover bg-center" style="background-image: url('{{ asset('images/kafe/esposa.jpg') }}'); box-shadow: 0 10px 6px -6px #727a79;">
    <div class="absolute inset-0 bg-black bg-opacity-60"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-20 sm:py-28 text-white">
        <p class="inline-block text-sm font-semibold bg-white/15 backdrop-blur px-3 py-1 rounded-full mb-5">
            <i class="fas fa-map-marker-alt text-yellow-400 mr-1"></i> Kota Bogor
        </p>
        <h1 class="text-4xl sm:text-6xl font-extrabold leading-tight max-w-3xl">Temukan Tempat Sesuai Keinginanmu</h1>
        <p class="text-lg sm:text-xl mt-4 max-w-2xl text-white/90">Cari tempat favoritmu hanya di TENO. Atur budget, tujuan, dan fasilitas, lalu kami urutkan kafe yang paling cocok.</p>

        <form action="{{ route('kafe.index') }}" method="GET" class="mt-8 bg-white rounded-full p-1.5 flex max-w-2xl shadow-xl">
            <input type="hidden" name="kirim" value="1">
            <label for="cariBeranda" class="sr-only">Cari kafe</label>
            <span class="pl-5 flex items-center text-gray-400"><i class="fas fa-magnifying-glass"></i></span>
            <input id="cariBeranda" type="search" name="q" placeholder="Cari nama kafe, alamat, atau suasana..."
                   class="flex-1 min-w-0 px-3 py-3 text-gray-800 rounded-full focus:outline-none">
            <button class="bg-gray-800 text-white px-6 sm:px-8 rounded-full font-semibold hover:bg-gray-700 transition">Cari</button>
        </form>

        <div class="mt-5 flex flex-wrap gap-2 items-center text-sm">
            <span class="text-white/80">Populer:</span>
            @foreach ($tujuan->take(4) as $t)
                <a href="{{ route('kafe.index', ['tujuan' => $t->Id_Tujuan, 'kirim' => 1]) }}"
                   class="bg-white/15 hover:bg-yellow-400 hover:text-gray-900 backdrop-blur px-3 py-1.5 rounded-full transition">
                    <i class="fas {{ $t->Ikon ?: 'fa-mug-hot' }} mr-1 text-xs"></i>{{ $t->Nama_Tujuan }}
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= RINGKASAN ================= --}}
<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <div class="text-center max-w-3xl mx-auto">
            <h2 class="text-3xl font-bold">Cari Tempat Ngopi Favoritmu dengan <span class="italic">TENO</span></h2>
            <p class="text-lg text-gray-700 mt-4">
                Kami memberikan rekomendasi tempat yang berada di daerah <span class="font-semibold">Bogor</span>,
                dilengkapi detail fasilitas, jam buka, menu, dan ulasan.
            </p>
        </div>

        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <a href="{{ route('kafe.index') }}" class="group text-center rounded-xl shadow-md p-6 bg-teal-800 hover:-translate-y-1 transition">
                <i class="fas fa-coffee text-white text-4xl"></i>
                <h3 class="text-white text-lg font-bold mt-4">Cari Kafe</h3>
                <p class="text-white/80 text-sm mt-1">Filter lengkap dan skor kecocokan</p>
                <span class="mt-4 inline-block px-4 py-2 bg-gray-800 text-white rounded-lg text-sm group-hover:bg-gray-700">Temukan Tempat</span>
            </a>
            <a href="{{ route('peta.index') }}" class="group text-center rounded-xl shadow-md p-6 bg-teal-800 hover:-translate-y-1 transition">
                <i class="fas fa-map-marker-alt text-white text-4xl"></i>
                <h3 class="text-white text-lg font-bold mt-4">Peta dan Terdekat</h3>
                <p class="text-white/80 text-sm mt-1">Lihat kafe di sekitar lokasimu</p>
                <span class="mt-4 inline-block px-4 py-2 bg-gray-900 text-white rounded-lg text-sm group-hover:bg-gray-800">Scan Sekitar</span>
            </a>
            <div class="text-center rounded-xl shadow-md p-6 bg-teal-800">
                <p class="text-5xl font-extrabold text-yellow-400">{{ $totalKafe }}</p>
                <h3 class="text-white text-lg font-bold mt-3">Kafe terdaftar</h3>
                <p class="text-white/80 text-sm mt-1">Sudah diverifikasi</p>
            </div>
            <div class="text-center rounded-xl shadow-md p-6 bg-teal-800">
                <p class="text-5xl font-extrabold text-yellow-400">{{ $kecamatan }}</p>
                <h3 class="text-white text-lg font-bold mt-3">Wilayah</h3>
                <p class="text-white/80 text-sm mt-1">Kecamatan di Kota Bogor</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= CARI BERDASARKAN TUJUAN ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <h2 class="text-3xl font-bold">Mau ke kafe untuk apa?</h2>
    <p class="text-gray-600 mt-1">Pilih tujuanmu, urutan kafe menyesuaikan.</p>
    <div class="mt-6 grid grid-cols-2 md:grid-cols-5 gap-4">
        @foreach ($tujuan as $t)
            <a href="{{ route('kafe.index', ['tujuan' => $t->Id_Tujuan, 'kirim' => 1]) }}"
               class="bg-white rounded-xl shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition p-5 text-center">
                <span class="w-14 h-14 mx-auto rounded-full bg-teal-800 text-white grid place-items-center text-xl"><i class="fas {{ $t->Ikon ?: 'fa-mug-hot' }}"></i></span>
                <p class="font-semibold mt-3">{{ $t->Nama_Tujuan }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $t->Deskripsi }}</p>
            </a>
        @endforeach
    </div>
</section>

{{-- ================= RATING TERTINGGI ================= --}}
<section class="bg-gray-100 pb-4">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex items-end justify-between mb-6">
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-800">Kafe dengan Rating Tertinggi</h2>
            <a href="{{ route('kafe.index', ['urut' => 'rating']) }}" class="hidden sm:block text-teal-800 font-semibold hover:underline">Lihat semua <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach ($unggulan as $k)
                <a href="{{ route('kafe.show', $k->Id_Kafe) }}" class="relative rounded-xl overflow-hidden shadow-lg group block">
                    <img src="{{ $k->foto_url }}" alt="{{ $k->Nama_Kafe }}" class="w-full h-72 object-cover transition-transform duration-500 group-hover:scale-110"
                         onerror="this.onerror=null;this.src='{{ asset('images/kafe-default.svg') }}'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent"></div>
                    <span class="absolute top-4 right-4 bg-white text-green-600 font-bold text-sm px-3 py-1 rounded-full shadow"><i class="fas fa-star text-yellow-400 mr-1 text-xs"></i>{{ number_format($k->Rating_Kafe, 1) }}</span>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <p class="text-xl font-semibold">{{ $k->Nama_Kafe }}</p>
                        <p class="text-sm text-white/80">{{ $k->kategori->Nama_Kategori ?? '' }}{{ $k->Kecamatan ? ' - ' . $k->Kecamatan : '' }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= CARA KERJA ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <h2 class="text-3xl font-bold text-center">Bagaimana TENO memilih kafe untukmu?</h2>
    <p class="text-gray-600 text-center mt-2 max-w-2xl mx-auto">Setiap kafe diberi skor dengan metode Weighted Scoring, lalu diurutkan dari yang paling cocok.</p>
    <div class="mt-10 grid md:grid-cols-4 gap-6">
        @foreach ([
            ['fa-sliders', 'Preferensi (P)', 'Kecocokan budget, tujuan kunjungan, dan fasilitas yang kamu pilih.'],
            ['fa-star', 'Rating (R)', 'Penilaian pengunjung terhadap kafe, dari skala 0 sampai 5.'],
            ['fa-route', 'Jarak (J)', 'Makin dekat dari lokasimu, makin tinggi nilainya.'],
            ['fa-chair', 'Meja (M)', 'Rasio meja yang masih tersedia terhadap total meja.'],
        ] as [$ic, $jd, $ket])
            <div class="bg-white rounded-xl shadow-sm p-6">
                <span class="w-12 h-12 rounded-full bg-teal-800 text-white grid place-items-center text-lg"><i class="fas {{ $ic }}"></i></span>
                <h3 class="font-bold mt-4">{{ $jd }}</h3>
                <p class="text-sm text-gray-600 mt-1">{{ $ket }}</p>
            </div>
        @endforeach
    </div>
    <p class="text-center mt-8 font-mono text-sm bg-white inline-block mx-auto px-5 py-2.5 rounded-lg shadow-sm w-full max-w-md">S = W1&middot;P + W2&middot;R + W3&middot;J + W4&middot;M</p>
</section>

@endsection
