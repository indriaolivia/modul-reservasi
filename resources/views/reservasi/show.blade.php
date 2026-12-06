@extends('layouts.teno')
@section('content')
@php
    $p = $r->pembayaran;
    // Struk DP hanya untuk reservasi yang masih berlaku; setelah dibatalkan diganti bukti pembatalan
    $adaStruk = $p?->status === 'lunas' && $r->status !== 'dibatalkan';
    $refund = $p?->pengembalian;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $nada = [
        'menunggu'      => ['bg-gray-50 ring-gray-200 text-gray-700',          'bg-gray-200 text-gray-600',       'fa-hourglass-half', 'Menunggu verifikasi'],
        'waiting_list'  => ['bg-sky-50 ring-sky-200 text-sky-800',             'bg-sky-100 text-sky-700',         'fa-list-ol',        'Anda di waiting list'],
        'disetujui'     => ['bg-amber-50 ring-amber-200 text-amber-900',       'bg-amber-100 text-amber-700',     'fa-wallet',         'Segera bayar DP'],
        'terkonfirmasi' => ['bg-emerald-50 ring-emerald-200 text-emerald-900', 'bg-emerald-100 text-emerald-700', 'fa-circle-check',   'Reservasi terkonfirmasi'],
        'selesai'       => ['bg-teal-50 ring-teal-200 text-teal-900',          'bg-teal-100 text-teal-700',       'fa-user-check',     'Terima kasih sudah datang'],
        'tidak_datang'  => ['bg-orange-50 ring-orange-200 text-orange-900',    'bg-orange-100 text-orange-700',   'fa-user-slash',     'Tercatat tidak datang'],
        'ditolak'       => ['bg-red-50 ring-red-200 text-red-800',             'bg-red-100 text-red-600',         'fa-circle-xmark',   'Reservasi ditolak'],
        'dibatalkan'    => ['bg-gray-50 ring-gray-200 text-gray-700',          'bg-gray-200 text-gray-600',       'fa-ban',            'Reservasi dibatalkan'],
    ][$r->status] ?? null;
@endphp

<div class="max-w-6xl mx-auto">
    <a href="{{ route('reservasi.index') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-teal-800 no-underline">
        <i class="fas fa-arrow-left text-xs"></i> Reservasi Saya
    </a>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2 mb-5">Detail Reservasi</h1>

    <div class="grid lg:grid-cols-5 gap-5 items-start">
        <div class="lg:col-span-3">
            @include('reservasi._rincian')
        </div>

        <div class="lg:col-span-2 lg:sticky lg:top-24 space-y-4">
            @if($nada)
                <div class="rounded-2xl ring-1 p-5 {{ $nada[0] }}">
                    <div class="flex items-start gap-3">
                        <span class="shrink-0 w-11 h-11 rounded-xl grid place-items-center {{ $nada[1] }}"><i class="fas {{ $nada[2] }}"></i></span>
                        <div class="text-sm leading-relaxed">
                            <div class="font-bold text-base mb-0.5">{{ $nada[3] }}</div>
                            @switch($r->status)
                                @case('menunggu')
                                    Sedang diperiksa pemilik kafe. Jika belum diverifikasi hingga
                                    <strong>{{ $r->mulaiPada()->subMinutes(\App\Services\ReservasiService::BATAS_VERIFIKASI_MENIT)->format('d/m H.i') }}</strong>,
                                    reservasi dibatalkan otomatis.
                                    @break
                                @case('waiting_list')
                                    <a href="{{ route('waitinglist.index') }}" class="font-semibold text-sky-800 underline">Lihat antrean</a>
                                    @break
                                @case('disetujui')
                                    Bayar sebelum pukul <strong>{{ $r->batas_bayar->format('H.i') }}</strong>.
                                    @break
                                @case('terkonfirmasi')
                                    {{ $r->bolehDibatalkan()
                                        ? 'Bisa dibatalkan hingga '.$r->tanggal->copy()->subDay()->format('d/m/Y').'.'
                                        : 'Sampai jumpa di kafe!' }}
                                    @break
                                @case('ditolak')
                                    Coba jadwal atau kafe lain.
                                    @break
                                @case('tidak_datang')
                                    DP tidak dikembalikan.
                                    @break
                                @case('dibatalkan')
                                    Slot sudah dilepas.
                                    @break
                            @endswitch
                        </div>
                    </div>
                </div>
            @endif

            @include('reservasi._tahapan')

            @if($refund && $refund->Status !== 'selesai')
                @include('reservasi._refund')
            @endif

            @if($r->bolehBayar() || $r->bolehDibatalkan())
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5 space-y-2">
                    @if($r->bolehBayar())
                        <a href="{{ route('pembayaran.show', $r) }}"
                           class="flex items-center justify-between w-full rounded-xl bg-teal-800 hover:bg-teal-900 text-white px-5 py-3.5 font-semibold no-underline transition shadow-md shadow-teal-800/20">
                            <span><i class="fas fa-wallet mr-2"></i>Bayar DP</span>
                            <span>{{ $rp($r->dp) }} <i class="fas fa-arrow-right ml-1 text-xs"></i></span>
                        </a>
                    @endif
                    @if($r->bolehDibatalkan())
                        <a href="{{ route('reservasi.batal', $r) }}"
                           class="block text-center w-full rounded-xl ring-1 ring-red-200 text-red-600 hover:bg-red-50 px-5 py-3 font-semibold no-underline transition">
                            <i class="fas fa-ban mr-2"></i>Batalkan Reservasi
                        </a>
                    @endif
                </div>
            @endif

            @if($r->status === 'dibatalkan')
                @include('reservasi._bukti-batal')
            @elseif($adaStruk)
                @include('pembayaran._struk')
            @endif
        </div>
    </div>
</div>

@endsection
