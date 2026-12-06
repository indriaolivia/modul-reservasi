@extends('layouts.teno')
@section('content')
@php
    $p = $r->pembayaran;
    $refund = $p?->pengembalian;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $nada = [
        'waiting_list'  => ['bg-sky-50 ring-sky-200 text-sky-800',             'bg-sky-100 text-sky-700',         'fa-list-ol',      'Di waiting list'],
        'disetujui'     => ['bg-amber-50 ring-amber-200 text-amber-900',       'bg-amber-100 text-amber-700',     'fa-wallet',       'Menunggu pembayaran DP'],
        'terkonfirmasi' => ['bg-emerald-50 ring-emerald-200 text-emerald-900', 'bg-emerald-100 text-emerald-700', 'fa-circle-check', 'Reservasi terkonfirmasi'],
        'selesai'       => ['bg-teal-50 ring-teal-200 text-teal-900',          'bg-teal-100 text-teal-700',       'fa-user-check',   'Pelanggan hadir'],
        'tidak_datang'  => ['bg-orange-50 ring-orange-200 text-orange-900',    'bg-orange-100 text-orange-700',   'fa-user-slash',   'Pelanggan tidak datang'],
        'ditolak'       => ['bg-red-50 ring-red-200 text-red-800',             'bg-red-100 text-red-600',         'fa-circle-xmark', 'Reservasi ditolak'],
        'dibatalkan'    => ['bg-gray-50 ring-gray-200 text-gray-700',          'bg-gray-200 text-gray-600',       'fa-ban',          'Reservasi dibatalkan'],
    ][$r->status] ?? null;
@endphp

<div class="max-w-6xl mx-auto">
    <a href="{{ route('pemilik.reservasi.index') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-teal-800 no-underline">
        <i class="fas fa-arrow-left text-xs"></i> Reservasi Masuk
    </a>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2 mb-5">Detail Reservasi</h1>

    <div class="grid lg:grid-cols-5 gap-5 items-start">
        <div class="lg:col-span-3">
            @include('reservasi._rincian')
        </div>

        <div class="lg:col-span-2 lg:sticky lg:top-24 space-y-4">
            @if($r->status === 'menunggu')
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 overflow-hidden">
                    <div class="px-5 py-4 bg-gradient-to-r from-teal-800 to-teal-700 text-white">
                        <div class="text-[11px] uppercase tracking-widest text-teal-100 font-semibold">Perlu tindakan</div>
                        <div class="text-lg font-bold">Verifikasi reservasi</div>
                    </div>
                    <div class="p-5">
                        <div class="rounded-xl p-3 mb-2 text-sm {{ $r->meja_cukup ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700' }}">
                            <div class="font-semibold">
                                @if($r->meja_cukup)
                                    <i class="fas fa-chair mr-1"></i>{{ $r->label_rencana }}
                                @else
                                    <i class="fas fa-triangle-exclamation mr-1"></i>Meja penuh, masukkan ke waiting list
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mb-3">
                            @forelse($r->tipe_meja->where('Jumlah', '>', 0) as $t)
                                <span class="rounded-lg px-2 py-1 text-xs font-medium ring-1 {{ $t->sisa > 0 ? 'bg-white ring-gray-200 text-gray-700' : 'bg-gray-50 ring-gray-100 text-gray-400 line-through' }}">
                                    {{ $t->Nama_Tipe }} ({{ $t->Kapasitas }}) · {{ $t->sisa }}/{{ $t->Jumlah }}
                                </span>
                            @empty
                                <a href="{{ route('pemilik.meja.index') }}" class="text-xs text-red-600 underline">Atur meja kafe terlebih dahulu</a>
                            @endforelse
                        </div>
                        <p class="text-xs text-gray-500 mb-4"><i class="far fa-clock mr-1"></i>Verifikasi sebelum <strong>{{ $r->mulaiPada()->subMinutes(\App\Services\ReservasiService::BATAS_VERIFIKASI_MENIT)->format('d/m/Y H.i') }}</strong>, setelah itu dibatalkan otomatis.</p>
                        <div class="flex gap-2 [&>form]:flex-1 [&_button]:w-full [&_button]:py-2">@include('pemilik.reservasi._aksi')</div>
                    </div>
                </div>
            @elseif($nada)
                <div class="rounded-2xl ring-1 p-5 {{ $nada[0] }}">
                    <div class="flex items-start gap-3">
                        <span class="shrink-0 w-11 h-11 rounded-xl grid place-items-center {{ $nada[1] }}"><i class="fas {{ $nada[2] }}"></i></span>
                        <div class="text-sm leading-relaxed">
                            <div class="font-bold text-base mb-0.5">{{ $nada[3] }}</div>
                            @switch($r->status)
                                @case('waiting_list')
                                    <a href="{{ route('pemilik.waitinglist.index') }}" class="font-semibold text-sky-800 underline">Kelola waiting list</a>
                                    @break
                                @case('disetujui')
                                    Batas bayar pukul <strong>{{ $r->batas_bayar->format('H.i') }}</strong>.
                                    @break
                                @case('terkonfirmasi')
                                    @if($r->bolehDitandaiKehadiran())
                                        Pelanggan sudah datang?
                                        <div class="flex gap-2 mt-3">@include('pemilik.reservasi._aksi')</div>
                                    @else
                                        Siapkan meja pukul {{ $r->slot->label }}.
                                    @endif
                                    @break
                                @case('tidak_datang')
                                    DP tidak dikembalikan.
                                    @break
                                @case('ditolak')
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

            @if($r->status === 'dibatalkan')
                @include('reservasi._bukti-batal')
            @endif

            @if($r->bolehDibatalkanPemilik())
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5">
                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalBatalKafe"
                            class="w-full rounded-xl ring-1 ring-red-200 text-red-600 hover:bg-red-50 px-5 py-3 font-semibold transition">
                        <i class="fas fa-ban mr-2"></i>Batalkan Reservasi
                    </button>
                    @if($p?->status === 'lunas')<p class="text-xs text-gray-500 mt-2 mb-0">DP {{ $rp($p->nominal) }} wajib dikembalikan.</p>@endif
                </div>
            @endif
        </div>
    </div>
</div>

@include('pemilik.reservasi._modal-tolak')

@if($r->bolehDibatalkanPemilik())
<div class="modal fade" id="modalBatalKafe" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pemilik.reservasi.batalkan', $r) }}" class="modal-content border-0 rounded-4 overflow-hidden">@csrf
            <div class="p-4">
                <div class="text-center">
                    <span class="mx-auto mb-3 w-14 h-14 rounded-full bg-red-50 text-red-500 grid place-items-center text-xl"><i class="fas fa-triangle-exclamation"></i></span>
                    <h5 class="font-bold text-gray-900">Batalkan reservasi {{ $r->user->name }}?</h5>
                    <p class="text-sm text-gray-500 mb-4">Slot dilepas{{ $p?->status === 'lunas' ? ' dan DP '.$rp($p->nominal).' dikembalikan penuh' : '' }}. Pelanggan menerima notifikasi beserta alasannya.</p>
                </div>
                <label for="alasanBatalKafe" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Alasan <span class="normal-case font-normal">(wajib, dikirim ke pelanggan)</span></label>
                <textarea id="alasanBatalKafe" name="alasan" rows="3" maxlength="200" required placeholder="Mis. kafe tutup mendadak karena pemadaman listrik"
                          class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition mb-4"></textarea>
                <div class="flex gap-2">
                    <button type="button" class="flex-1 rounded-xl ring-1 ring-gray-300 text-gray-700 hover:bg-gray-50 py-2.5 font-semibold" data-bs-dismiss="modal">Kembali</button>
                    <button class="flex-1 rounded-xl bg-red-600 hover:bg-red-700 text-white py-2.5 font-semibold">Ya, Batalkan</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
