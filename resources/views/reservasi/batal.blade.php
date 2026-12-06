@extends('layouts.teno')
@section('content')
@php
    $p = $r->pembayaran;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $lunas = $p?->status === 'lunas';
    $ringkasan = [
        ['fa-hashtag',      'Kode reservasi', $r->kode()],
        ['fa-store',        'Kafe',           $r->kafe->Nama_Kafe],
        ['fa-calendar-day', 'Tanggal',        $r->tanggal->locale('id')->translatedFormat('l, d F Y')],
        ['fa-clock',        'Slot waktu',     $r->slot->label],
        ['fa-chair',        'Meja',           (in_array($r->status, \App\Models\Reservasi::AKTIF) ? ($r->labelMeja() ?? '-') . ' · ' : '') . $r->jumlah_orang . ' orang'],
        ['fa-wallet',       'DP',             $rp($r->dp) . ' · ' . ($lunas ? 'sudah dibayar' : 'belum dibayar')],
    ];
@endphp

<div class="max-w-xl mx-auto">
    <a href="{{ route('reservasi.show', $r) }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-teal-800 no-underline">
        <i class="fas fa-arrow-left text-xs"></i> Detail reservasi
    </a>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2 mb-5">Batalkan Reservasi</h1>

    <form method="POST" action="{{ route('reservasi.batalkan', $r) }}" class="space-y-4">@csrf
        {{-- Ringkasan reservasi yang akan dibatalkan --}}
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5">
            <dl class="divide-y divide-gray-100 m-0">
                @foreach($ringkasan as [$ikon, $label, $nilai])
                    <div class="flex items-center justify-between gap-4 py-2.5 text-sm">
                        <dt class="text-gray-500 font-normal"><i class="fas {{ $ikon }} w-5 text-teal-700"></i>{{ $label }}</dt>
                        <dd class="m-0 font-semibold text-gray-900 text-right">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Kebijakan DP / refund --}}
        <p class="text-sm px-1 mb-0 {{ $lunas ? 'text-emerald-700' : 'text-gray-500' }}">
            <i class="fas fa-circle-info mr-1"></i>{{ $lunas ? 'DP ' . $rp($p->nominal) . ' dikembalikan penuh ke rekening yang kamu isi.' : 'Belum ada DP yang dibayar.' }}
        </p>

        {{-- Alasan --}}
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5">
            <div class="text-sm font-bold text-gray-900 mb-3">Alasan pembatalan</div>
            <div class="space-y-1.5 mb-2">
                @foreach(\App\Models\PengembalianDana::ALASAN_PELANGGAN as $a)
                    <label class="flex items-center gap-2.5 rounded-xl ring-1 ring-gray-200 px-3 py-2 text-sm text-gray-700 cursor-pointer has-[:checked]:ring-red-300 has-[:checked]:bg-red-50">
                        <input type="radio" name="alasan" value="{{ $a }}" required class="accent-red-600" @checked(old('alasan') === $a)> {{ $a }}
                    </label>
                @endforeach
            </div>
            <textarea name="catatan" rows="2" maxlength="150" placeholder="Keterangan (wajib jika Lainnya)"
                      class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition">{{ old('catatan') }}</textarea>
            @error('alasan')<div class="text-xs text-red-600 mt-1">{{ $message }}</div>@enderror
            @error('catatan')<div class="text-xs text-red-600 mt-1">{{ $message }}</div>@enderror
        </div>

        @if($lunas)
            <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5">
                <div class="text-sm font-bold text-gray-900 mb-3">Tujuan pengembalian DP</div>
                @include('reservasi._form-refund')
            </div>
        @endif

        <div class="flex gap-2">
            <a href="{{ route('reservasi.show', $r) }}" class="flex-1 text-center rounded-xl ring-1 ring-gray-300 text-gray-700 hover:bg-gray-50 py-3 font-semibold no-underline">Kembali</a>
            <button class="flex-1 rounded-xl bg-red-600 hover:bg-red-700 text-white py-3 font-semibold"
                    onclick="return confirm('Batalkan reservasi {{ $r->kode() }}?')">
                <i class="fas fa-ban mr-1"></i>Ya, Batalkan
            </button>
        </div>
    </form>
</div>
@endsection
