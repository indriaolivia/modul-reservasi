{{--
    Kartu pengembalian DP (dipakai di detail reservasi pelanggan & pemilik).
    Butuh: $r, $p, $refund (PengembalianDana), $rp.
--}}
@php
    $pemilik = request()->routeIs('pemilik.*');
    [$warnaRefund, $ikonRefund, $judulRefund] = match ($refund->Status) {
        'menunggu_data' => ['bg-amber-50 ring-amber-200 text-amber-900', 'fa-file-pen', $pemilik ? 'Menunggu rekening pelanggan' : 'Isi rekening pengembalian DP'],
        'diproses'      => ['bg-sky-50 ring-sky-200 text-sky-900', 'fa-rotate-left', $pemilik ? 'Kembalikan DP ke pelanggan' : 'Pengembalian DP diproses'],
        default         => ['bg-emerald-50 ring-emerald-200 text-emerald-900', 'fa-circle-check', 'DP sudah dikembalikan'],
    };
@endphp

<div class="rounded-2xl ring-1 p-5 {{ $warnaRefund }}">
    <div class="flex items-start gap-3 mb-3">
        <span class="shrink-0 w-11 h-11 rounded-xl grid place-items-center bg-white/70"><i class="fas {{ $ikonRefund }}"></i></span>
        <div>
            <div class="text-[11px] uppercase tracking-widest font-semibold opacity-70">Pengembalian DP</div>
            <div class="font-bold text-base">{{ $judulRefund }}</div>
        </div>
        <div class="ml-auto text-lg font-extrabold">{{ $rp($refund->Nominal) }}</div>
    </div>

    <div class="text-sm leading-relaxed space-y-2">
        @if($refund->Status !== 'menunggu_data')
            <div class="rounded-xl bg-white/70 p-3 space-y-1">
                <div class="flex justify-between gap-3"><span class="opacity-70">Tujuan</span><span class="font-semibold text-right">{{ $refund->Metode_Tujuan }}</span></div>
                <div class="flex justify-between gap-3"><span class="opacity-70">Nomor</span><span class="font-semibold font-mono">{{ $refund->Nomor_Tujuan }}</span></div>
                <div class="flex justify-between gap-3"><span class="opacity-70">Atas nama</span><span class="font-semibold text-right">{{ $refund->Atas_Nama }}</span></div>
                <div class="flex justify-between gap-3"><span class="opacity-70">Diminta</span><span>{{ $refund->Diminta_Pada?->format('d/m/Y H.i') }}</span></div>
                @if($refund->Selesai_Pada)
                    <div class="flex justify-between gap-3"><span class="opacity-70">Ditransfer</span><span>{{ $refund->Selesai_Pada->format('d/m/Y H.i') }}</span></div>
                @endif
                @if($refund->Catatan)
                    <div class="pt-1 border-t border-dashed border-gray-300"><span class="opacity-70">Catatan kafe:</span> {{ $refund->Catatan }}</div>
                @endif
            </div>
        @endif

        @switch($refund->Status)
            @case('menunggu_data')
                @if($pemilik)
                    <p class="mb-0">Menunggu pelanggan mengisi rekening.</p>
                @else
                    <form method="POST" action="{{ route('reservasi.refund', $r) }}" class="rounded-xl bg-white p-3 text-gray-800">@csrf
                        @include('reservasi._form-refund')
                        <button class="mt-3 w-full rounded-xl bg-teal-800 hover:bg-teal-900 text-white py-2.5 font-semibold">Simpan</button>
                    </form>
                @endif
                @break

            @case('diproses')
                @if($pemilik)
                    <form method="POST" action="{{ route('pemilik.reservasi.refund', $r) }}" class="space-y-2">@csrf
                        <input name="catatan" maxlength="200" placeholder="No. referensi (opsional)"
                               class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition">
                        <button class="w-full rounded-xl bg-teal-800 hover:bg-teal-900 text-white py-2.5 font-semibold"
                                onclick="return confirm('Pastikan DP {{ $rp($refund->Nominal) }} sudah ditransfer. Konfirmasi sekarang?')">
                            <i class="fas fa-check mr-1"></i>Sudah saya transfer
                        </button>
                    </form>
                @else
                    <p class="mb-0">Menunggu transfer dari kafe.</p>
                @endif
                @break
        @endswitch
    </div>
</div>
