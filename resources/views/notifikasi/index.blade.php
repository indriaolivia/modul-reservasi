@extends('layouts.teno')
@section('content')
@php
    // Ikon & warna ditebak dari judul notifikasi: [kata kunci, warna lingkaran, ikon]
    $jenis = [
        [['pengingat'],                          'bg-indigo-50 text-indigo-600 ring-indigo-100',    'fa-clock'],
        [['berakhir'],                           'bg-rose-50 text-rose-600 ring-rose-100',          'fa-ban'],
        [['tidak datang'],                       'bg-orange-50 text-orange-600 ring-orange-100',    'fa-user-slash'],
        [['ditolak', 'dikeluarkan'],               'bg-red-50 text-red-600 ring-red-100',             'fa-circle-xmark'],
        [['dibatalkan', 'dilepas'],                'bg-rose-50 text-rose-600 ring-rose-100',          'fa-ban'],
        [['dp diterima'],                          'bg-emerald-50 text-emerald-600 ring-emerald-100', 'fa-receipt'],
        [['berhasil'],                             'bg-emerald-50 text-emerald-600 ring-emerald-100', 'fa-circle-check'],
        [['disetujui'],                            'bg-amber-50 text-amber-600 ring-amber-100',       'fa-wallet'],
        [['giliran', 'meja tersedia'],             'bg-yellow-50 text-yellow-600 ring-yellow-100',    'fa-bell'],
        [['waiting list'],                         'bg-sky-50 text-sky-600 ring-sky-100',             'fa-list-ol'],
        [['baru masuk'],                           'bg-teal-50 text-teal-700 ring-teal-100',          'fa-inbox'],
    ];
    $gaya = function (string $judul) use ($jenis) {
        $judul = mb_strtolower($judul);
        foreach ($jenis as [$kunci, $warna, $ikon]) {
            if (\Illuminate\Support\Str::contains($judul, $kunci)) return [$warna, $ikon];
        }
        return ['bg-teal-50 text-teal-700 ring-teal-100', 'fa-bell'];
    };
    $kelompok = $daftar->groupBy(fn ($n) => match (true) {
        $n->created_at->isToday()     => 'Hari ini',
        $n->created_at->isYesterday() => 'Kemarin',
        default => $n->created_at->locale('id')->translatedFormat('l, d F Y'),
    });
    $baru = $daftar->whereNull('read_at')->count();
@endphp

<div class="max-w-3xl mx-auto">
    {{-- Judul --}}
    <div class="flex items-end justify-between gap-4 mb-6">
        <div class="flex items-center gap-4">
            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-700 to-emerald-500 text-white grid place-items-center shadow-lg shadow-teal-700/25">
                <i class="fas fa-bell text-lg"></i>
            </span>
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 m-0">Notifikasi</h1>
                <p class="text-sm text-gray-500 m-0">
                    @if($baru)
                        <span class="font-semibold text-teal-700">{{ $baru }} notifikasi baru</span> sejak kunjungan terakhir
                    @else
                        Semua kabar seputar reservasi Anda
                    @endif
                </p>
            </div>
        </div>
        @if($daftar->isNotEmpty())
            <span class="hidden sm:inline-flex text-xs font-semibold text-gray-500 bg-white ring-1 ring-gray-200 rounded-full px-3 py-1.5">{{ $daftar->count() }} terbaru</span>
        @endif
    </div>

    @forelse($kelompok as $hari => $isi)
        <div class="flex items-center gap-3 mt-6 mb-3 first:mt-0">
            <span class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ $hari }}</span>
            <span class="flex-1 h-px bg-gray-200"></span>
        </div>

        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 overflow-hidden divide-y divide-gray-100">
            @foreach($isi as $n)
                @php
                    [$warna, $ikon] = $gaya($n->data['judul'] ?? '');
                    $url = $n->data['url'] ?? null;
                    $belum = is_null($n->read_at);
                @endphp
                <div class="group relative flex gap-4 px-5 py-4 transition {{ $belum ? 'bg-teal-50/40' : '' }} {{ $url ? 'hover:bg-gray-50' : '' }}">
                    @if($url)<a href="{{ $url }}" class="absolute inset-0 z-10" aria-label="{{ $n->data['judul'] ?? 'Notifikasi' }}"></a>@endif
                    @if($belum)<span class="absolute left-0 inset-y-3 w-1 rounded-r-full bg-teal-600"></span>@endif

                    <span class="shrink-0 w-11 h-11 rounded-xl ring-1 grid place-items-center {{ $warna }}">
                        <i class="fas {{ $ikon }}"></i>
                    </span>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="font-semibold text-gray-900 leading-snug">
                                {{ $n->data['judul'] ?? 'Info' }}
                                @if($belum)
                                    <span class="ml-1 align-middle inline-flex items-center text-[10px] font-bold uppercase tracking-wide text-white bg-teal-600 rounded-full px-2 py-0.5">Baru</span>
                                @endif
                            </div>
                            <span class="shrink-0 text-xs text-gray-400 whitespace-nowrap mt-0.5" title="{{ $n->created_at->format('d/m/Y H.i') }}">
                                {{ $n->created_at->locale('id')->diffForHumans() }}
                            </span>
                        </div>
                        @if(! empty($n->data['pesan']))
                            <p class="text-sm text-gray-600 leading-relaxed mt-1 mb-0">{{ $n->data['pesan'] }}</p>
                        @endif
                        @if($url)
                            <span class="inline-flex items-center gap-1.5 mt-2 text-xs font-semibold text-teal-700 group-hover:text-teal-900">
                                Lihat detail <i class="fas fa-arrow-right text-[10px] transition-transform group-hover:translate-x-0.5"></i>
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 px-6 py-16 text-center">
            <div class="relative mx-auto w-20 h-20 mb-5">
                <span class="absolute inset-0 rounded-full bg-teal-100 animate-ping opacity-30"></span>
                <span class="relative w-20 h-20 rounded-full bg-gradient-to-br from-teal-50 to-emerald-100 text-teal-700 grid place-items-center text-2xl">
                    <i class="far fa-bell"></i>
                </span>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-1">Belum ada notifikasi</h2>
            <p class="text-sm text-gray-500 max-w-xs mx-auto mb-5">Kabar soal reservasi, pembayaran DP, dan waiting list akan muncul di sini.</p>
            @unless(auth()->user()->isPemilik())
                <a href="{{ route('kafe.index') }}" class="inline-flex items-center gap-2 rounded-full bg-teal-800 hover:bg-teal-900 text-white text-sm font-semibold px-5 py-2.5 no-underline transition">
                    <i class="fas fa-magnifying-glass text-xs"></i> Cari kafe
                </a>
            @endunless
        </div>
    @endforelse
</div>
@endsection
