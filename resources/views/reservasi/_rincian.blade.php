{{-- Rincian reservasi (pelanggan & pemilik). Variabel: $r (Reservasi) --}}
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $sisaBayar = max(0, $r->total_pesanan - $r->dp);
    $info = [
        ['fa-calendar-day', 'Tanggal',      $r->tanggal->locale('id')->translatedFormat('l, d F Y')],
        ['fa-clock',        'Slot waktu',   $r->slot->label],
        ['fa-user-group',   'Jumlah orang', $r->jumlah_orang . ' orang'],
        ['fa-user',         'Pelanggan',    $r->user->name],
    ];
    // Meja ditampilkan setelah dialokasikan (disetujui / giliran waiting list)
    $labelMeja = in_array($r->status, ['menunggu', 'ditolak']) || ($r->status === 'waiting_list' && $r->waitingList?->status !== 'giliran')
        ? null : $r->labelMeja();
    if ($labelMeja) $info[] = ['fa-chair', 'Meja', $labelMeja];
@endphp

<div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 overflow-hidden mb-4">
    {{-- Banner kafe --}}
    <div class="relative h-36 sm:h-44 bg-teal-900">
        <img src="{{ $r->kafe->foto_url }}" alt="{{ $r->kafe->Nama_Kafe }}" class="absolute inset-0 w-full h-full object-cover opacity-60">
        <div class="absolute inset-0 bg-gradient-to-t from-teal-950/90 via-teal-900/40 to-transparent"></div>
        <div class="absolute top-3 right-3">@include('partials.status', ['status' => $r->status])</div>
        <div class="absolute bottom-0 inset-x-0 p-5 text-white">
            <div class="text-[11px] uppercase tracking-widest text-teal-100/80 font-semibold">Reservasi {{ $r->kode() }}</div>
            <h2 class="text-xl sm:text-2xl font-extrabold leading-tight m-0">{{ $r->kafe->Nama_Kafe }}</h2>
            @if($r->kafe->Lokasi_Kafe)
                <div class="text-xs text-teal-50/90 mt-1 truncate"><i class="fas fa-location-dot mr-1"></i>{{ $r->kafe->Lokasi_Kafe }}</div>
            @endif
        </div>
    </div>

    <div class="p-5 sm:p-6">
        {{-- Info utama --}}
        <div class="grid grid-cols-2 gap-3">
            @foreach($info as [$ikon, $judul, $nilai])
                <div class="flex items-start gap-3 rounded-xl bg-gray-50 p-3">
                    <span class="shrink-0 w-9 h-9 rounded-lg bg-teal-100 text-teal-800 grid place-items-center"><i class="fas {{ $ikon }} text-sm"></i></span>
                    <div class="min-w-0">
                        <div class="text-[11px] uppercase tracking-wide text-gray-500 font-semibold">{{ $judul }}</div>
                        <div class="text-sm font-semibold text-gray-800 break-words">{{ $nilai }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Pesanan --}}
        <div class="flex items-center justify-between mt-6 mb-2">
            <h3 class="text-sm font-bold text-gray-800 m-0"><i class="fas fa-mug-hot text-teal-700 mr-1.5"></i>Pesanan</h3>
            <span class="text-xs text-gray-500">{{ $r->items->sum('qty') }} item</span>
        </div>
        <ul class="divide-y divide-gray-100 rounded-xl ring-1 ring-gray-100 m-0 p-0 list-none">
            @forelse($r->items as $it)
                <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="shrink-0 min-w-[2rem] h-7 px-1.5 rounded-md bg-teal-50 text-teal-800 text-xs font-bold grid place-items-center">{{ $it->qty }}×</span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-gray-800 truncate">{{ $it->menu->Nama_Menu ?? 'Menu' }}</div>
                            <div class="text-xs text-gray-400">{{ $rp($it->harga) }} / porsi</div>
                        </div>
                    </div>
                    <span class="text-sm font-semibold text-gray-700 whitespace-nowrap">{{ $rp($it->qty * $it->harga) }}</span>
                </li>
            @empty
                <li class="px-4 py-3 text-sm text-gray-400">Tidak ada pesanan menu.</li>
            @endforelse
        </ul>

        {{-- Ringkasan biaya --}}
        <div class="mt-4 rounded-xl bg-gradient-to-br from-teal-50 to-emerald-50 ring-1 ring-teal-100 p-4 space-y-1.5 text-sm">
            <div class="flex justify-between text-gray-600"><span>Total pesanan</span><span class="font-semibold text-gray-800">{{ $rp($r->total_pesanan) }}</span></div>
            <div class="flex justify-between text-gray-600"><span>Sisa bayar di kafe</span><span class="font-semibold text-gray-800">{{ $rp($sisaBayar) }}</span></div>
            <div class="flex justify-between items-center border-t border-dashed border-teal-200 pt-2 mt-2">
                <span class="font-semibold text-teal-900">DP {{ \App\Services\ReservasiService::DP_PERSEN }}%</span>
                <span class="text-lg font-extrabold text-teal-800">{{ $rp($r->dp) }}</span>
            </div>
        </div>

        @if(in_array($r->status, ['dibatalkan', 'ditolak']) && $r->alasan_batal)
            <div class="mt-4 flex gap-3 rounded-xl bg-red-50 ring-1 ring-red-100 p-4 text-sm text-red-700">
                <i class="fas fa-comment-dots mt-0.5"></i>
                <div><span class="font-semibold">{{ $r->status === 'ditolak' ? 'Alasan ditolak' : 'Alasan batal' }}:</span> {{ $r->alasan_batal }}</div>
            </div>
        @endif

        <div class="mt-4 text-xs text-gray-400"><i class="far fa-clock mr-1"></i>Dibuat {{ $r->created_at?->format('d/m/Y H.i') }}</div>
    </div>
</div>
