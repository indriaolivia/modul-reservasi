@extends('layouts.teno')
@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $aktif = ['menunggu', 'waiting_list', 'disetujui', 'terkonfirmasi'];
    [$mendatang, $riwayat] = $daftar->partition(
        fn ($r) => in_array($r->status, $aktif) && $r->tanggal->gte(today())
    );
    $mendatang = $mendatang->sortBy(fn ($r) => $r->tanggal->format('Ymd') . $r->slot->label);
    $grup = array_filter(['Mendatang' => $mendatang, 'Riwayat' => $riwayat], fn ($g) => $g->isNotEmpty());
@endphp

<div class="max-w-3xl mx-auto">
    <div class="flex items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900 m-0">Reservasi Saya</h1>
            <p class="text-sm text-gray-500 mt-1 mb-0">{{ $daftar->count() }} reservasi</p>
        </div>
        <a href="{{ route('kafe.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gray-900 hover:bg-teal-800 text-white text-sm font-semibold px-4 py-2.5 no-underline transition">
            <i class="fas fa-plus text-xs"></i> Reservasi baru
        </a>
    </div>

    @forelse($grup as $judul => $isi)
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mt-8 mb-3 first:mt-0">{{ $judul }}</h2>

        <div class="space-y-3">
            @foreach($isi as $r)
                @php
                    $lalu = $judul === 'Riwayat';
                    $catatan = match (true) {
                        $r->status === 'disetujui'     => ['Bayar sebelum ' . $r->batas_bayar->format('H.i'), 'text-amber-600'],
                        $r->status === 'menunggu'      => ['Menunggu verifikasi kafe', 'text-gray-400'],
                        $r->status === 'waiting_list'  => ['Dalam antrean', 'text-sky-600'],
                        $r->pembayaran?->pengembalian?->Status === 'menunggu_data' => ['Isi rekening pengembalian DP', 'text-amber-600'],
                        $r->pembayaran?->status === 'proses_refund' => ['Pengembalian DP ' . $rp($r->pembayaran->nominal) . ' diproses', 'text-sky-600'],
                        $r->pembayaran?->status === 'dikembalikan' => ['DP ' . $rp($r->pembayaran->nominal) . ' dikembalikan', 'text-emerald-600'],
                        $r->status === 'terkonfirmasi' => ['DP lunas · ' . $rp($r->dp), 'text-emerald-600'],
                        $r->status === 'tidak_datang'  => ['DP tidak dikembalikan', 'text-orange-600'],
                        in_array($r->status, ['ditolak', 'dibatalkan']) && $r->alasan_batal => [$r->alasan_batal, 'text-gray-400'],
                        default => [null, ''],
                    };
                @endphp
                <div class="group relative flex items-center gap-4 rounded-2xl bg-white ring-1 ring-gray-200/80 p-4 transition hover:ring-gray-300 hover:shadow-sm {{ $lalu ? 'opacity-70 hover:opacity-100' : '' }}">
                    <a href="{{ route('reservasi.show', $r) }}" class="absolute inset-0 z-0 rounded-2xl" aria-label="Detail reservasi {{ $r->kafe->Nama_Kafe }}"></a>

                    {{-- Tanggal --}}
                    <div class="shrink-0 w-14 text-center rounded-xl py-2 {{ $lalu ? 'bg-gray-50 text-gray-400' : 'bg-teal-50 text-teal-800' }}">
                        <div class="text-[10px] font-bold uppercase tracking-wider">{{ $r->tanggal->locale('id')->translatedFormat('M') }}</div>
                        <div class="text-xl font-extrabold leading-none mt-0.5">{{ $r->tanggal->format('d') }}</div>
                        <div class="text-[10px] font-medium mt-0.5">{{ $r->tanggal->locale('id')->translatedFormat('D') }}</div>
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-gray-900 truncate">{{ $r->kafe->Nama_Kafe }}</span>
                            @include('partials.status', ['status' => $r->status])
                        </div>
                        <div class="text-sm text-gray-500 mt-0.5">{{ $r->slot->label }} · {{ $r->jumlah_orang }} orang · {{ $rp($r->total_pesanan) }}</div>
                        @if($catatan[0])
                            <div class="text-xs font-medium mt-1 {{ $catatan[1] }}">{{ $catatan[0] }}</div>
                        @endif
                    </div>

                    {{-- Aksi --}}
                    <div class="relative z-10 shrink-0 flex items-center gap-1">
                        @if($r->bolehBayar())
                            <a href="{{ route('pembayaran.show', $r) }}" class="rounded-full bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold px-3.5 py-2 no-underline transition">Bayar DP</a>
                        @elseif($r->status === 'waiting_list')
                            <a href="{{ route('waitinglist.index') }}" class="rounded-full ring-1 ring-sky-200 text-sky-700 hover:bg-sky-50 text-xs font-semibold px-3.5 py-2 no-underline transition">Antrean</a>
                        @endif
                        @if($r->bolehDibatalkan())
                            <a href="{{ route('reservasi.batal', $r) }}"
                               class="w-8 h-8 rounded-full grid place-items-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition no-underline" title="Batalkan">
                                <i class="fas fa-xmark text-sm"></i>
                            </a>
                        @endif
                        <i class="fas fa-chevron-right text-xs text-gray-300 group-hover:text-gray-500 transition ml-1 pointer-events-none"></i>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="rounded-3xl bg-white ring-1 ring-gray-200/80 px-6 py-16 text-center">
            <span class="mx-auto mb-5 w-16 h-16 rounded-full bg-teal-50 text-teal-700 grid place-items-center text-xl"><i class="far fa-calendar"></i></span>
            <h2 class="text-lg font-bold text-gray-900 mb-1">Belum ada reservasi</h2>
            <p class="text-sm text-gray-500 mb-5">Temukan kafe favoritmu dan pesan meja.</p>
            <a href="{{ route('kafe.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gray-900 hover:bg-teal-800 text-white text-sm font-semibold px-5 py-2.5 no-underline transition">
                <i class="fas fa-magnifying-glass text-xs"></i> Cari kafe
            </a>
        </div>
    @endforelse
</div>
@endsection
