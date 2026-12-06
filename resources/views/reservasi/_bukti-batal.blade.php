{{--
    Bukti pembatalan (menggantikan struk DP setelah reservasi dibatalkan).
    Dipakai di detail reservasi pelanggan & pemilik. Variabel: $r (Reservasi, status "dibatalkan").
--}}
@php
    $p = $r->pembayaran;
    $refund = $p?->pengembalian;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $waktuBatal = $refund?->Diminta_Pada ?? $r->updated_at;

    // [teks status DP, kelas warna]
    [$statusDp, $warnaDp] = match (true) {
        $refund?->Status === 'selesai'       => ['Dikembalikan ' . $refund->Selesai_Pada?->format('d/m/Y H.i'), 'text-emerald-700'],
        $refund?->Status === 'diproses'      => ['Sedang diproses kafe', 'text-sky-700'],
        $refund?->Status === 'menunggu_data' => ['Menunggu rekening pelanggan', 'text-amber-700'],
        $p?->status === 'dikembalikan'       => ['Dikembalikan', 'text-emerald-700'],
        default                              => ['Tidak ada DP dibayar', 'text-gray-500'],
    };
    $nominalRefund = $refund?->Nominal ?? ($p?->status === 'dikembalikan' ? $p->nominal : 0);
@endphp

@once
@push('head')
<style>
    .bukti-batal { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 14px; }
    .bukti-batal .garis { border-top: 1px dashed #999; margin: 10px 0; }
    .bukti-batal .baris { display: flex; justify-content: space-between; gap: 12px; }
    .bukti-batal .baris > span:last-child { text-align: right; }
    @media print {
        body * { visibility: hidden; }
        .bukti-batal, .bukti-batal * { visibility: visible; }
        .bukti-batal { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; border: 0 !important; }
    }
</style>
@endpush
@endonce

<div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-sm font-bold text-gray-800 m-0"><i class="fas fa-file-circle-xmark text-red-500 mr-1.5"></i>Bukti Pembatalan</h3>
        <button type="button" onclick="window.print()" class="rounded-lg bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold px-3 py-1.5 transition"><i class="fas fa-print mr-1"></i>Cetak</button>
    </div>

    <div class="bukti-batal rounded-xl bg-gray-50 ring-1 ring-gray-200 p-4">
        <div class="text-center">
            <div class="fw-bold fs-6">{{ $r->kafe->Nama_Kafe }}</div>
            <div class="fw-bold mt-1 text-danger">RESERVASI DIBATALKAN</div>
            <div class="small">{{ $r->nomorBuktiBatal() }}</div>
        </div>

        <div class="garis"></div>
        <div class="baris"><span>Kode reservasi</span><span>{{ $r->kode() }}</span></div>
        <div class="baris"><span>Tanggal</span><span>{{ $r->tanggal->format('d/m/Y') }}</span></div>
        <div class="baris"><span>Slot</span><span>{{ $r->slot->label }}</span></div>
        <div class="baris"><span>Meja</span><span>{{ $r->labelMeja() ? $r->labelMeja() . ' · ' : '' }}{{ $r->jumlah_orang }} orang</span></div>

        <div class="garis"></div>
        <div class="baris"><span>Status</span><span class="fw-bold text-danger">DIBATALKAN</span></div>
        <div class="baris"><span>Waktu batal</span><span>{{ $waktuBatal?->format('d/m/Y H.i') }}</span></div>
        <div class="baris"><span>Oleh</span><span>{{ $r->dibatalkanOleh() }}</span></div>
        <div class="baris"><span>Alasan</span><span>{{ $r->alasanBatalSingkat() ?: '-' }}</span></div>

        <div class="garis"></div>
        <div class="baris"><span>DP dibayar</span><span>{{ $nominalRefund ? $rp($nominalRefund) : '-' }}</span></div>
        @if($nominalRefund)
            <div class="baris fw-bold"><span>Pengembalian</span><span>{{ $rp($nominalRefund) }} (100%)</span></div>
        @endif
        <div class="baris"><span>Status DP</span><span class="fw-bold {{ $warnaDp }}">{{ $statusDp }}</span></div>
        @if($refund?->Nomor_Tujuan)
            <div class="baris"><span>Tujuan</span><span>{{ $refund->tujuan() }}</span></div>
        @endif
        @if($refund?->Catatan)
            <div class="baris"><span>Ref. transfer</span><span>{{ $refund->Catatan }}</span></div>
        @endif

    </div>
</div>
