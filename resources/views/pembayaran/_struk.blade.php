{{-- Struk pembayaran DP (dipakai di detail reservasi pelanggan & pemilik). Variabel: $r (Reservasi) --}}
@php
    $p = $r->pembayaran;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

@once
@push('head')
<style>
    .struk { max-width: 420px; margin: 0 auto; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 14px; background: #fff; }
    .struk .garis { border-top: 1px dashed #999; margin: 10px 0; }
    .struk .baris { display: flex; justify-content: space-between; gap: 12px; }
    @media print {
        body * { visibility: hidden; }
        .struk, .struk * { visibility: visible; }
        .struk { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; border: 0 !important; }
    }
</style>
@endpush
@endonce

<div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5 mb-3">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-sm font-bold text-gray-800 m-0"><i class="fas fa-receipt text-teal-700 mr-1.5"></i>Struk DP</h3>
        <button type="button" onclick="window.print()" class="rounded-lg bg-teal-800 hover:bg-teal-900 text-white text-xs font-semibold px-3 py-1.5 transition"><i class="fas fa-print mr-1"></i>Cetak</button>
    </div>

    <div class="struk rounded-xl bg-gray-50 ring-1 ring-gray-200 p-4">
        <div class="text-center">
            <div class="fw-bold fs-5">{{ $r->kafe->Nama_Kafe }}</div>
            @if($r->kafe->Lokasi_Kafe)<div class="small text-muted">{{ $r->kafe->Lokasi_Kafe }}</div>@endif
            <div class="fw-bold mt-2">STRUK PEMBAYARAN DP</div>
            <div class="small">{{ $p->nomorStruk() }}</div>
        </div>

        <div class="garis"></div>
        <div class="baris"><span>No. reservasi</span><span>{{ $r->kode() }}</span></div>
        <div class="baris"><span>Pelanggan</span><span class="text-end">{{ $r->user->name }}</span></div>
        <div class="baris"><span>Tanggal</span><span>{{ $r->tanggal->format('d/m/Y') }}</span></div>
        <div class="baris"><span>Slot</span><span>{{ $r->slot->label }}</span></div>
        <div class="baris"><span>Jumlah orang</span><span>{{ $r->jumlah_orang }}</span></div>

        <div class="garis"></div>
        @foreach($r->items as $it)
            <div>{{ $it->menu->Nama_Menu ?? 'Menu' }}</div>
            <div class="baris small"><span>{{ $it->qty }} x {{ $rp($it->harga) }}</span><span>{{ $rp($it->qty * $it->harga) }}</span></div>
        @endforeach

        <div class="garis"></div>
        <div class="baris"><span>Total pesanan</span><span>{{ $rp($r->total_pesanan) }}</span></div>
        <div class="baris fw-bold"><span>DP {{ \App\Services\ReservasiService::DP_PERSEN }}%</span><span>{{ $rp($p->nominal) }}</span></div>
        <div class="baris"><span>Sisa bayar di kafe</span><span>{{ $rp(max(0, $r->total_pesanan - $p->nominal)) }}</span></div>

        <div class="garis"></div>
        <div class="baris"><span>Metode</span><span>{{ $p->metode }}</span></div>
        <div class="baris"><span>Dibayar</span><span>{{ $p->dibayar_at?->format('d/m/Y H.i') }}</span></div>
        <div class="baris"><span>Status</span>
            <span class="fw-bold {{ $p->status === 'lunas' ? 'text-success' : 'text-danger' }}">
                {{ ['lunas' => 'LUNAS', 'proses_refund' => 'PROSES PENGEMBALIAN'][$p->status] ?? 'DIKEMBALIKAN' }}</span></div>
        @if($p->status === 'proses_refund')
            <div class="small text-danger mt-1">Reservasi dibatalkan, DP {{ $rp($p->nominal) }} sedang dikembalikan.</div>
        @elseif($p->status === 'dikembalikan')
            <div class="small text-danger mt-1">Reservasi dibatalkan, DP {{ $rp($p->nominal) }} dikembalikan ke {{ $p->pengembalian?->tujuan() ?? $p->metode }}.</div>
        @endif

        <div class="garis"></div>
        <div class="text-center small text-muted">Tunjukkan struk ini saat datang ke kafe.<br>Terima kasih telah reservasi lewat TENO.</div>
    </div>
</div>
