@extends('layouts.teno')
@section('content')
@php
    $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $total = $antrean->sum(fn ($g) => $g->count());
    // Hanya antrean "giliran" (meja sudah ditahan) yang bisa di-acc -> tidak ada overbooking
    $siapAcc = $antrean->sum(fn ($g) => $g->where('status', 'giliran')->count());
@endphp

<div class="max-w-5xl mx-auto">
    {{-- Judul --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div class="flex items-center gap-4">
            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-500 text-white grid place-items-center shadow-lg shadow-sky-500/25">
                <i class="fas fa-list-ol text-lg"></i>
            </span>
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 m-0">Waiting List</h1>
                <p class="text-sm text-gray-500 m-0">Antrean pelanggan saat slot penuh. Antrean bisa di-acc setelah meja tersedia (status Giliran).</p>
            </div>
        </div>
        <div class="flex gap-2">
            <span class="inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-gray-200 px-3.5 py-2 text-sm"><span class="font-extrabold text-gray-900">{{ $total }}</span><span class="text-gray-500">antrean</span></span>
            <span class="inline-flex items-center gap-2 rounded-xl bg-yellow-50 ring-1 ring-yellow-200 px-3.5 py-2 text-sm"><span class="font-extrabold text-yellow-800">{{ $siapAcc }}</span><span class="text-yellow-700">siap di-acc</span></span>
        </div>
    </div>


    @forelse($antrean as $grup)
        @php($awal = $grup->first())
        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 overflow-hidden mb-5">
            {{-- Kepala grup --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 bg-gradient-to-r from-gray-50 to-white border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-12 text-center rounded-xl bg-white ring-1 ring-gray-200 overflow-hidden shadow-sm">
                        <div class="bg-teal-700 text-white text-[10px] font-bold uppercase py-0.5">{{ $awal->tanggal->locale('id')->translatedFormat('M') }}</div>
                        <div class="text-lg font-extrabold text-gray-900 leading-tight py-0.5">{{ $awal->tanggal->format('d') }}</div>
                    </div>
                    <div>
                        <div class="font-bold text-gray-900">{{ $awal->tanggal->locale('id')->translatedFormat('l, d F Y') }}</div>
                        <div class="text-xs text-gray-500 flex flex-wrap gap-x-3">
                            <span><i class="fas fa-clock text-teal-700 mr-1"></i>{{ $awal->slot->label }}</span>
                            <span><i class="fas fa-store text-teal-700 mr-1"></i>{{ $awal->reservasi->kafe->Nama_Kafe }}</span>
                        </div>
                    </div>
                </div>
                <span class="text-xs font-semibold text-gray-600 bg-gray-100 rounded-full px-3 py-1">{{ $grup->count() }} antrean</span>
            </div>

            {{-- Antrean --}}
            <ol class="m-0 p-0 list-none divide-y divide-gray-100">
                @foreach($grup as $w)
                    @php($siap = $w->status === 'giliran')
                    <li class="relative flex flex-col sm:flex-row sm:items-center gap-4 px-5 py-4 {{ $siap ? 'bg-yellow-50/60' : '' }}">
                        @if($siap)<span class="absolute left-0 inset-y-0 w-1 bg-yellow-400"></span>@endif

                        <div class="flex items-center gap-4 flex-1 min-w-0">
                            <span class="shrink-0 w-11 h-11 rounded-xl grid place-items-center font-extrabold
                                {{ $loop->first ? 'bg-gradient-to-br from-amber-400 to-orange-400 text-white shadow-md shadow-amber-400/30' : 'bg-gray-100 text-gray-500' }}">
                                {{ $loop->iteration }}
                            </span>
                            <span class="shrink-0 w-10 h-10 rounded-full bg-gradient-to-br from-teal-600 to-emerald-500 text-white text-xs font-bold grid place-items-center">{{ $inisial($w->reservasi->user->name) }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('pemilik.reservasi.show', $w->reservasi) }}" class="block font-bold text-gray-900 no-underline hover:text-teal-800 truncate">{{ $w->reservasi->user->name }}</a>
                                <div class="text-xs text-gray-500">
                                    <i class="fas fa-user-group mr-1"></i>{{ $w->reservasi->jumlah_orang }} orang
                                    <span class="mx-1.5 text-gray-300">•</span>
                                    <i class="fas fa-right-to-bracket mr-1"></i>Masuk {{ $w->masuk_at->format('H.i') }}
                                    @if($siap && $w->reservasi->labelMeja())
                                        <span class="mx-1.5 text-gray-300">•</span>
                                        <i class="fas fa-chair mr-1"></i>Ditahan: {{ $w->reservasi->labelMeja() }}
                                    @endif
                                </div>
                                @if($siap && $w->reservasi->batas_bayar)
                                    <div class="text-xs font-semibold text-yellow-700 mt-0.5"><i class="far fa-clock mr-1"></i>Acc sebelum {{ $w->reservasi->batas_bayar->format('H.i') }}, setelah itu disetujui otomatis</div>
                                @elseif($loop->first)
                                    <div class="text-xs text-gray-500 mt-0.5"><i class="fas fa-hourglass-half mr-1"></i>Menunggu meja kosong</div>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                            @include('partials.status', ['status' => $w->status])
                            @if($siap)
                                <form method="POST" action="{{ route('pemilik.waitinglist.validasi', $w) }}" class="m-0">@csrf
                                    <button class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold px-4 py-2 shadow-sm shadow-teal-700/20 transition">
                                        <i class="fas fa-check text-xs"></i>Acc
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('pemilik.waitinglist.keluarkan', $w) }}" class="m-0"
                                  onsubmit="return confirm('Keluarkan {{ addslashes($w->reservasi->user->name) }} dari waiting list?')">@csrf
                                <button class="inline-flex items-center gap-1.5 rounded-xl ring-1 ring-gray-200 text-gray-600 hover:text-red-600 hover:ring-red-200 hover:bg-red-50 text-sm font-semibold px-3.5 py-2 transition">
                                    <i class="fas fa-right-from-bracket text-xs"></i>Keluarkan
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 px-6 py-16 text-center">
            <span class="mx-auto mb-5 w-20 h-20 rounded-full bg-gradient-to-br from-sky-50 to-indigo-100 text-sky-600 grid place-items-center text-2xl"><i class="fas fa-mug-saucer"></i></span>
            <h2 class="text-lg font-bold text-gray-900 mb-1">Tidak ada antrean aktif</h2>
            <p class="text-sm text-gray-500 max-w-sm mx-auto mb-5">Pelanggan masuk ke waiting list saat slot penuh dan Anda memilih "Waiting List" pada reservasinya.</p>
            <a href="{{ route('pemilik.reservasi.index') }}" class="inline-flex items-center gap-2 rounded-full bg-teal-800 hover:bg-teal-900 text-white text-sm font-semibold px-5 py-2.5 no-underline transition">
                <i class="fas fa-inbox text-xs"></i> Lihat Reservasi Masuk
            </a>
        </div>
    @endforelse
</div>
@endsection
