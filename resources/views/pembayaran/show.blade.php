@extends('layouts.teno')
@section('content')
@php
    $r = $reservasi;
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $dp = $rp($r->dp);
    $kodeBayar = 'TENO' . str_pad((string) $r->id, 8, '0', STR_PAD_LEFT);
    $va = '8808' . str_pad((string) $r->id, 10, '0', STR_PAD_LEFT);
    $metodeLama = old('metode', 'QRIS');
    $ikonMetode = ['QRIS' => 'fa-qrcode', 'E-Wallet' => 'fa-wallet', 'Transfer Bank' => 'fa-building-columns'];
    $persen = \App\Services\ReservasiService::DP_PERSEN;
@endphp

<div class="max-w-xl mx-auto">
    <a href="{{ route('reservasi.show', $r) }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-teal-800 no-underline">
        <i class="fas fa-arrow-left text-xs"></i> Detail reservasi
    </a>

    <form method="POST" action="{{ route('pembayaran.bayar', $r) }}" class="mt-4 space-y-4">
        @csrf

        {{-- Nominal --}}
        <section class="bg-white rounded-3xl ring-1 ring-gray-200 shadow-sm p-6 text-center">
            <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-100 px-3 py-1 text-xs font-semibold">
                <i class="far fa-clock"></i>
                <span>Bayar sebelum {{ $r->batas_bayar->format('H.i') }}</span>
                <span class="text-amber-300">•</span>
                <span id="sisa" class="tabular-nums">--:--</span>
            </div>

            <div class="mt-5 text-xs font-semibold uppercase tracking-widest text-gray-400">DP {{ $persen }}%</div>
            <div class="text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-900 mt-1">{{ $dp }}</div>

            <div class="mt-4 text-sm text-gray-500">
                <span class="font-semibold text-gray-700">{{ $r->kafe->Nama_Kafe }}</span><br>
                {{ $r->tanggal->locale('id')->translatedFormat('l, d F Y') }} · {{ $r->slot->label }} · {{ $r->jumlah_orang }} orang
            </div>

            <details class="group mt-5 text-left border-t border-dashed border-gray-200 pt-4">
                <summary class="flex items-center justify-center gap-1.5 text-xs font-semibold text-teal-700 cursor-pointer list-none select-none [&::-webkit-details-marker]:hidden">
                    Lihat rincian <i class="fas fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="mt-4 space-y-1.5 text-sm">
                    @foreach($r->items as $it)
                        <div class="flex justify-between text-gray-500"><span>{{ $it->qty }}× {{ $it->menu->Nama_Menu ?? 'Menu' }}</span><span>{{ $rp($it->qty * $it->harga) }}</span></div>
                    @endforeach
                    <div class="flex justify-between pt-2 mt-2 border-t border-gray-100 text-gray-700"><span>Total pesanan</span><span class="font-semibold">{{ $rp($r->total_pesanan) }}</span></div>
                    <div class="flex justify-between text-gray-700"><span>DP {{ $persen }}% (sekarang)</span><span class="font-semibold">{{ $dp }}</span></div>
                    <div class="flex justify-between text-gray-400"><span>Sisa, dibayar di kafe</span><span>{{ $rp(max(0, $r->total_pesanan - $r->dp)) }}</span></div>
                </div>
            </details>
        </section>

        {{-- Metode --}}
        <section class="bg-white rounded-3xl ring-1 ring-gray-200 shadow-sm p-6">
            <h2 class="text-sm font-bold text-gray-900 mb-3">Metode pembayaran</h2>

            <div class="grid grid-cols-3 gap-2">
                @foreach($metode as $m => $penyedia)
                    <label class="relative cursor-pointer rounded-2xl ring-1 ring-gray-200 px-2 py-3.5 text-center transition hover:ring-gray-300
                                  has-[:checked]:ring-2 has-[:checked]:ring-teal-600 has-[:checked]:bg-teal-50/50">
                        <input type="radio" name="metode" value="{{ $m }}" class="pilih-metode peer sr-only" required @checked($metodeLama === $m)>
                        <i class="fas {{ $ikonMetode[$m] ?? 'fa-money-bill' }} text-lg text-gray-400 peer-checked:text-teal-700"></i>
                        <div class="mt-1.5 text-xs font-semibold text-gray-600 peer-checked:text-teal-800">{{ $m }}</div>
                    </label>
                @endforeach
            </div>

            @foreach($metode as $m => $penyedia)
                <div class="instruksi mt-5" data-metode="{{ $m }}" hidden>
                    @if($penyedia)
                        <div class="flex flex-wrap gap-2 mb-5">
                            @foreach($penyedia as $pv)
                                <label class="cursor-pointer rounded-full ring-1 ring-gray-200 px-4 py-1.5 text-sm font-medium text-gray-600 transition hover:ring-gray-300
                                              has-[:checked]:bg-gray-900 has-[:checked]:text-white has-[:checked]:ring-gray-900">
                                    <input type="radio" name="penyedia" value="{{ $pv }}" class="sr-only" @checked(old('penyedia') === $pv) disabled>{{ $pv }}
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if($m === 'QRIS')
                        <div class="flex flex-col sm:flex-row items-center gap-5">
                            <div class="shrink-0 rounded-2xl ring-1 ring-gray-200 p-3 bg-white"><div id="qris"></div></div>
                            @php
                                $langkah = ['Buka m-banking atau e-wallet yang mendukung QRIS.', 'Scan kode QR di samping.', 'Pastikan nominal ' . $dp . ', lalu bayar.'];
                            @endphp
                            @include('pembayaran._langkah')
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-gray-50 px-4 py-3 mb-5">
                            <div>
                                <div class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">{{ $m === 'E-Wallet' ? 'Kode bayar' : 'Virtual Account · TENO Reservasi' }}</div>
                                <div class="font-mono text-lg font-bold text-gray-900 tracking-wide">{{ $m === 'E-Wallet' ? $kodeBayar : $va }}</div>
                            </div>
                            <button type="button" data-salin="{{ $m === 'E-Wallet' ? $kodeBayar : $va }}"
                                    class="shrink-0 rounded-xl ring-1 ring-gray-200 bg-white text-gray-600 hover:text-teal-800 text-xs font-semibold px-3 py-2 transition">
                                <i class="far fa-copy mr-1"></i>Salin
                            </button>
                        </div>
                        @php
                            $langkah = $m === 'E-Wallet'
                                ? ['Pilih e-wallet di atas, lalu buka aplikasinya.', 'Pilih menu Bayar / Transfer ke Merchant.', 'Masukkan kode bayar dan bayar tepat ' . $dp . '.']
                                : ['Pilih bank di atas, lalu buka m-banking / ATM.', 'Transfer ke nomor Virtual Account di atas.', 'Transfer tepat ' . $dp . ', tidak kurang atau lebih.'];
                        @endphp
                        @include('pembayaran._langkah')
                    @endif
                </div>
            @endforeach

            @error('penyedia')<p class="mt-3 mb-0 text-sm text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>@enderror
        </section>

        {{-- Ketentuan & bayar --}}
        <section class="bg-white rounded-3xl ring-1 ring-gray-200 shadow-sm p-6">
            <details class="group">
                <summary class="flex items-center justify-between cursor-pointer list-none select-none [&::-webkit-details-marker]:hidden text-sm font-bold text-gray-900">
                    Ketentuan pembayaran DP <i class="fas fa-chevron-down text-[10px] text-gray-400 transition-transform group-open:rotate-180"></i>
                </summary>
                <ul class="mt-3 mb-0 pl-4 space-y-1.5 text-sm text-gray-500 list-disc marker:text-gray-300">
                    <li>DP {{ $persen }}% dari total pesanan, dibayar penuh dalam satu kali transaksi.</li>
                    <li>Batas bayar {{ \App\Services\ReservasiService::BATAS_BAYAR_MENIT }} menit sejak disetujui. Lewat dari itu, reservasi dibatalkan otomatis.</li>
                    <li>Pembatalan maksimal H-1 ({{ $r->tanggal->copy()->subDay()->format('d/m/Y') }}); DP dikembalikan penuh ke rekening / e-wallet yang Anda isi saat membatalkan.</li>
                    <li>Pembatalan di hari H tidak dapat dilakukan.</li>
                    <li>Tidak datang tanpa pembatalan, DP tidak dikembalikan.</li>
                </ul>
            </details>

            <label class="flex items-start gap-3 mt-4 pt-4 border-t border-gray-100 cursor-pointer">
                <input type="checkbox" name="setuju" value="1" required @checked(old('setuju'))
                       class="mt-0.5 w-5 h-5 rounded-md border-gray-300 text-teal-700 focus:ring-teal-500 accent-teal-700">
                <span class="text-sm text-gray-600">Saya menyetujui ketentuan di atas dan membayar tepat <strong class="text-gray-900">{{ $dp }}</strong>.</span>
            </label>
            @error('setuju')<p class="mt-2 mb-0 text-sm text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>@enderror

            <button class="mt-5 w-full rounded-2xl bg-gray-900 hover:bg-teal-800 text-white font-semibold py-4 transition flex items-center justify-center gap-2">
                <i class="fas fa-lock text-xs opacity-70"></i> Bayar {{ $dp }}
            </button>
            <p class="text-center text-xs text-gray-400 mt-3 mb-0">Sisa {{ $rp(max(0, $r->total_pesanan - $r->dp)) }} dibayar langsung di kafe.</p>
        </section>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    // Tampilkan instruksi sesuai metode; penyedia hanya aktif untuk metode terpilih
    const tampilkan = () => {
        const dipilih = document.querySelector('.pilih-metode:checked')?.value;
        document.querySelectorAll('.instruksi').forEach(el => {
            const aktif = el.dataset.metode === dipilih;
            el.hidden = !aktif;
            el.querySelectorAll('input[name=penyedia]').forEach(i => { i.disabled = !aktif; i.required = aktif; });
        });
    };
    document.querySelectorAll('.pilih-metode').forEach(r => r.addEventListener('change', tampilkan));
    tampilkan();

    // Salin kode bayar / VA
    document.querySelectorAll('[data-salin]').forEach(b => b.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(b.dataset.salin); window.toast?.('Disalin: ' + b.dataset.salin); }
        catch { window.toast?.('Gagal menyalin', false); }
    }));

    if (window.QRCode) {
        new QRCode(document.getElementById('qris'), { text: 'TENO|DP|{{ $kodeBayar }}|{{ $r->dp }}', width: 132, height: 132 });
    }

    const batas = new Date('{{ $r->batas_bayar->toIso8601String() }}');
    const el = document.getElementById('sisa');
    const tick = () => {
        const s = Math.floor((batas - new Date()) / 1000);
        if (s <= 0) { location.reload(); return; }   // server membatalkan otomatis
        el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    };
    tick(); setInterval(tick, 1000);
</script>
@endpush
