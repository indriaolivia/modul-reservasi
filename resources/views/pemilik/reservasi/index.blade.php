@extends('layouts.teno')
@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $kafeSaya = auth()->user()->kafeDimiliki()->orderBy('Nama_Kafe')->pluck('Nama_Kafe');

    $kartu = [
        ['menunggu',     'Menunggu verifikasi', 'fa-hourglass-half', 'from-slate-500 to-slate-700',   'Perlu tindakan Anda'],
        ['disetujui',    'Disetujui',           'fa-circle-check',   'from-teal-600 to-emerald-500',  'Menunggu DP & terkonfirmasi'],
        ['waiting_list', 'Waiting list',        'fa-list-ol',        'from-sky-500 to-indigo-500',    'Antrean aktif'],
        ['ditolak',      'Ditolak',             'fa-circle-xmark',   'from-rose-500 to-red-600',      'Reservasi yang ditolak'],
    ];

    // Tab filter: [kunci, label, status yang masuk]
    $tab = [
        ['semua',         'Semua',         null],
        ['menunggu',      'Menunggu',      ['menunggu']],
        ['disetujui',     'Menunggu DP',   ['disetujui']],
        ['terkonfirmasi', 'Terkonfirmasi', ['terkonfirmasi']],
        ['hadir',         'Hadir / Tidak datang', ['selesai', 'tidak_datang']],
        ['batal',         'Ditolak / Batal', ['ditolak', 'dibatalkan']],
    ];
    $hitungTab = fn ($s) => $s ? $daftar->whereIn('status', $s)->count() : $daftar->count();
@endphp

<div class="max-w-6xl mx-auto">
    {{-- Judul --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <div class="text-sm font-semibold text-teal-700">Halo, {{ auth()->user()->name }} 👋</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 m-0">Reservasi Masuk</h1>
            <p class="text-sm text-gray-500 mt-1 mb-0">
                @if($kafeSaya->isNotEmpty())
                    Mengelola <span class="font-semibold text-gray-700">{{ $kafeSaya->implode(', ') }}</span>
                @else
                    Anda belum memiliki kafe terdaftar.
                @endif
            </p>
        </div>
        <a href="{{ route('pemilik.waitinglist.index') }}" class="inline-flex items-center gap-2 self-start sm:self-auto rounded-xl bg-white ring-1 ring-gray-200 hover:ring-teal-300 text-gray-700 hover:text-teal-800 text-sm font-semibold px-4 py-2.5 no-underline transition">
            <i class="fas fa-list-ol text-teal-700"></i> Kelola Waiting List
            @if($stat['waiting_list'])<span class="bg-sky-100 text-sky-700 text-xs rounded-full px-2 py-0.5">{{ $stat['waiting_list'] }}</span>@endif
        </a>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        @foreach($kartu as [$k, $label, $ikon, $warna, $ket])
            <div class="relative overflow-hidden rounded-2xl bg-white ring-1 ring-gray-200 shadow-sm p-4 sm:p-5">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-gradient-to-br {{ $warna }} opacity-10"></div>
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br {{ $warna }} text-white grid place-items-center shadow-md mb-3"><i class="fas {{ $ikon }} text-sm"></i></span>
                <div class="text-3xl font-extrabold text-gray-900 leading-none">{{ $stat[$k] }}</div>
                <div class="text-sm font-semibold text-gray-700 mt-1">{{ $label }}</div>
                <div class="text-xs text-gray-400 hidden sm:block">{{ $ket }}</div>
            </div>
        @endforeach
    </div>

    @if($daftar->isNotEmpty())
        {{-- Filter --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div class="flex gap-1 overflow-x-auto no-scrollbar bg-white ring-1 ring-gray-200 rounded-2xl p-1" role="tablist">
                @foreach($tab as [$kunci, $label, $status])
                    <button type="button" data-tab="{{ $kunci }}" data-status="{{ $status ? implode(',', $status) : '' }}"
                            class="tab-res shrink-0 inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition {{ $loop->first ? 'bg-teal-700 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100' }}">
                        {{ $label }}
                        <span class="text-[11px] rounded-full px-1.5 {{ $loop->first ? 'bg-white/20' : 'bg-gray-100 text-gray-500' }}">{{ $hitungTab($status) }}</span>
                    </button>
                @endforeach
            </div>
            @if($kafeSaya->count() > 1)
                <div class="relative">
                    <i class="fas fa-store absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                    <select id="filterKafe" class="appearance-none w-full md:w-64 rounded-xl bg-white ring-1 ring-gray-200 border-0 pl-9 pr-9 py-2.5 text-sm font-medium text-gray-700 focus:ring-2 focus:ring-teal-500 outline-none">
                        <option value="">Semua kafe</option>
                        @foreach($kafeSaya as $nama)<option>{{ $nama }}</option>@endforeach
                    </select>
                    <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
                </div>
            @endif
        </div>

        {{-- Daftar --}}
        <div class="space-y-3" id="daftarReservasi">
            @foreach($daftar as $r)
                <div class="item-res group bg-white rounded-2xl ring-1 ring-gray-200 shadow-sm hover:shadow-md hover:ring-teal-200 transition p-4 sm:p-5 {{ $r->status === 'menunggu' ? 'border-l-4 border-l-amber-400' : '' }}"
                     data-status="{{ $r->status }}" data-kafe="{{ $r->kafe->Nama_Kafe }}">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                        {{-- Pelanggan --}}
                        <div class="flex items-center gap-3 lg:w-64 shrink-0 min-w-0">
                            <span class="shrink-0 w-11 h-11 rounded-full bg-gradient-to-br from-teal-600 to-emerald-500 text-white text-sm font-bold grid place-items-center">{{ $inisial($r->user->name) }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('pemilik.reservasi.show', $r) }}" class="block font-bold text-gray-900 no-underline hover:text-teal-800 truncate">{{ $r->user->name }}</a>
                                <div class="text-xs text-gray-500"><i class="fas fa-user-group mr-1"></i>{{ $r->jumlah_orang }} orang · #{{ $r->id }}</div>
                            </div>
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 ring-1 ring-gray-100 px-2.5 py-1.5 text-gray-700 font-medium"><i class="fas fa-store text-teal-700"></i>{{ $r->kafe->Nama_Kafe }}</span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 ring-1 ring-gray-100 px-2.5 py-1.5 text-gray-700 font-medium"><i class="fas fa-calendar-day text-teal-700"></i>{{ $r->tanggal->locale('id')->translatedFormat('D, d M Y') }}</span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 ring-1 ring-gray-100 px-2.5 py-1.5 text-gray-700 font-medium"><i class="fas fa-clock text-teal-700"></i>{{ $r->slot->label }}</span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 ring-1 ring-gray-100 px-2.5 py-1.5 text-gray-800 font-bold"><i class="fas fa-receipt text-teal-700"></i>{{ $rp($r->total_pesanan) }}</span>
                            @if($r->status === 'menunggu')
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-semibold {{ $r->meja_cukup ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600' }}">
                                    <i class="fas fa-chair"></i>{{ $r->meja_cukup ? $r->label_rencana : 'Meja cocok habis · sisa ' . $r->sisa_meja . ' meja' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 ring-1 ring-gray-100 px-2.5 py-1.5 text-gray-600 font-medium" title="Belum diverifikasi sampai jam ini = dibatalkan otomatis">
                                    <i class="far fa-clock"></i>Verifikasi sebelum {{ $r->mulaiPada()->subMinutes(\App\Services\ReservasiService::BATAS_VERIFIKASI_MENIT)->format('d/m H.i') }}
                                </span>
                            @elseif($r->status === 'terkonfirmasi')
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 text-emerald-700 px-2.5 py-1.5 font-semibold"><i class="fas fa-chair"></i>Siapkan meja</span>
                            @elseif($r->pembayaran?->pengembalian?->Status === 'diproses')
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-sky-50 text-sky-700 px-2.5 py-1.5 font-semibold"><i class="fas fa-rotate-left"></i>Kembalikan DP {{ $rp($r->pembayaran->pengembalian->Nominal) }}</span>
                            @elseif($r->pembayaran?->pengembalian?->Status === 'menunggu_data')
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 text-amber-700 px-2.5 py-1.5 font-semibold"><i class="fas fa-file-pen"></i>Menunggu rekening refund</span>
                            @endif
                        </div>

                        {{-- Status & aksi --}}
                        <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                            @include('partials.status', ['status' => $r->status])
                            @include('pemilik.reservasi._aksi')
                            <a href="{{ route('pemilik.reservasi.show', $r) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl ring-1 ring-gray-200 text-gray-600 hover:text-teal-800 hover:ring-teal-300 text-sm font-semibold px-3.5 py-2 no-underline transition">
                                Detail <i class="fas fa-arrow-right text-[10px] transition-transform group-hover:translate-x-0.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            <div id="kosongFilter" class="hidden bg-white rounded-2xl ring-1 ring-dashed ring-gray-300 px-6 py-10 text-center text-sm text-gray-500">
                <i class="fas fa-filter text-2xl text-gray-300 mb-2 block"></i>Tidak ada reservasi untuk filter ini.
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 px-6 py-16 text-center">
            <span class="mx-auto mb-5 w-20 h-20 rounded-full bg-gradient-to-br from-teal-50 to-emerald-100 text-teal-700 grid place-items-center text-2xl"><i class="fas fa-inbox"></i></span>
            <h2 class="text-lg font-bold text-gray-900 mb-1">Belum ada reservasi masuk</h2>
            <p class="text-sm text-gray-500 max-w-sm mx-auto mb-0">Reservasi dari pelanggan akan muncul di sini. Anda juga akan menerima notifikasi setiap ada reservasi baru.</p>
        </div>
    @endif
</div>

@include('pemilik.reservasi._modal-tolak')

@push('scripts')
<script>
(function () {
    const tabs = document.querySelectorAll('.tab-res'), items = document.querySelectorAll('.item-res');
    const kafe = document.getElementById('filterKafe'), kosong = document.getElementById('kosongFilter');
    if (!items.length) return;
    let status = '';

    const terapkan = () => {
        let tampil = 0;
        items.forEach(el => {
            const ok = (!status || status.split(',').includes(el.dataset.status)) && (!kafe || !kafe.value || el.dataset.kafe === kafe.value);
            el.classList.toggle('hidden', !ok);
            tampil += ok;
        });
        kosong.classList.toggle('hidden', tampil > 0);
    };

    tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => {
            const aktif = x === t;
            x.classList.toggle('bg-teal-700', aktif); x.classList.toggle('text-white', aktif); x.classList.toggle('shadow-sm', aktif);
            x.classList.toggle('text-gray-500', !aktif); x.classList.toggle('hover:bg-gray-100', !aktif);
            const n = x.querySelector('span');
            n.classList.toggle('bg-white/20', aktif); n.classList.toggle('bg-gray-100', !aktif); n.classList.toggle('text-gray-500', !aktif);
        });
        status = t.dataset.status;
        terapkan();
    }));
    kafe?.addEventListener('change', terapkan);
})();
</script>
@endpush
@endsection
