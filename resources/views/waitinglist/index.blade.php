@extends('layouts.teno')
@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900 m-0">Waiting List Saya</h1>
        <p class="text-sm text-gray-500 mt-1 mb-0">Kami kabari saat meja tersedia. Waktu tunggu tidak bisa diperkirakan karena antrean hanya maju saat ada meja kosong.</p>
    </div>

    <div class="space-y-4">
        @forelse($daftar as $w)
            @php
                $r = $w->reservasi;
                $depan = $w->antreanDiDepan();
                $tahap = ['menunggu' => 1, 'giliran' => 2, 'disetujui' => 3][$w->status] ?? 1;
                $langkah = ['Antre', 'Meja tersedia', 'Di-acc kafe', 'Bayar DP'];
            @endphp
            <section class="rounded-3xl bg-white ring-1 ring-gray-200/80 overflow-hidden">
                <div class="flex flex-col sm:flex-row">
                    {{-- Nomor antrean --}}
                    <div class="sm:w-44 shrink-0 flex sm:flex-col items-center justify-center gap-4 sm:gap-1 px-6 py-5 sm:py-8 bg-gradient-to-br from-sky-50 to-indigo-50 text-center">
                        <div class="text-[11px] font-bold uppercase tracking-widest text-sky-500">Antrean</div>
                        <div class="text-5xl font-extrabold tracking-tight text-gray-900 leading-none">#{{ $depan + 1 }}</div>
                        <div class="text-xs text-gray-500 sm:mt-2">
                            @if($depan)
                                {{ $depan }} antrean di depan
                            @else
                                Paling depan
                            @endif
                        </div>
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-gray-900 truncate">{{ $r->kafe->Nama_Kafe }}</div>
                                <div class="text-sm text-gray-500 mt-0.5">
                                    {{ $w->tanggal->locale('id')->translatedFormat('D, d M Y') }} · {{ $w->slot->label }} · {{ $r->jumlah_orang }} orang
                                </div>
                            </div>
                            @include('partials.status', ['status' => $w->status])
                        </div>

                        {{-- Tahapan --}}
                        <ol class="flex items-center gap-1.5 mt-5 mb-1 p-0 list-none">
                            @foreach($langkah as $i => $teks)
                                <li class="flex-1">
                                    <div class="h-1.5 rounded-full {{ $tahap > $i ? 'bg-teal-600' : ($tahap === $i ? 'bg-teal-200' : 'bg-gray-100') }}"></div>
                                    <div class="mt-1.5 text-[11px] font-medium {{ $tahap >= $i ? 'text-gray-700' : 'text-gray-400' }}">{{ $teks }}</div>
                                </li>
                            @endforeach
                        </ol>

                        @if($w->status === 'giliran' && $r->batas_bayar)
                            <div class="mt-3 text-xs font-medium text-yellow-700"><i class="fas fa-bell mr-1"></i>Meja ditahan untukmu. Tagihan DP dikirim paling lambat pukul {{ $r->batas_bayar->format('H.i') }}.</div>
                        @elseif($w->status === 'menunggu')
                            <div class="mt-3 text-xs text-gray-500"><i class="fas fa-circle-info mr-1"></i>Antrean maju saat ada meja kosong (pembatalan / DP tidak dibayar). Berakhir otomatis jika belum dapat meja hingga slot dimulai.</div>
                        @endif
                        @if($w->status === 'disetujui' && $r->batas_bayar)
                            <div class="mt-3 text-xs font-medium text-amber-600"><i class="far fa-clock mr-1"></i>Bayar sebelum {{ $r->batas_bayar->format('H.i') }}</div>
                        @endif

                        <div class="flex items-center gap-2 mt-5">
                            @if($r->bolehBayar())
                                <a href="{{ route('pembayaran.show', $r) }}" class="rounded-full bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold px-5 py-2 no-underline transition">Bayar DP</a>
                            @endif
                            <a href="{{ route('reservasi.show', $r) }}" class="rounded-full ring-1 ring-gray-200 hover:ring-gray-300 text-gray-700 text-sm font-semibold px-4 py-2 no-underline transition">Detail</a>
                            <form method="POST" action="{{ route('waitinglist.keluar', $w) }}" class="m-0 ml-auto"
                                  onsubmit="return confirm('Keluar dari waiting list?')">@csrf
                                <button class="text-sm font-medium text-gray-400 hover:text-red-600 transition">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        @empty
            <div class="rounded-3xl bg-white ring-1 ring-gray-200/80 px-6 py-16 text-center">
                <span class="mx-auto mb-5 w-16 h-16 rounded-full bg-sky-50 text-sky-600 grid place-items-center text-xl"><i class="fas fa-list-ol"></i></span>
                <h2 class="text-lg font-bold text-gray-900 mb-1">Tidak ada antrean</h2>
                <p class="text-sm text-gray-500 mb-5">Kamu tidak sedang berada di waiting list.</p>
                <a href="{{ route('reservasi.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gray-900 hover:bg-teal-800 text-white text-sm font-semibold px-5 py-2.5 no-underline transition">Reservasi Saya</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
