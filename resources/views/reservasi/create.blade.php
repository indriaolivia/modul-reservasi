@extends('layouts.app')
@section('title', 'Reservasi ' . $kafe->Nama_Kafe . ' - TENO')

@section('content')
@php
    use Carbon\Carbon;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $tgl = Carbon::parse($tanggal);
    $errorForm = collect($errors->getMessages())->except('aksi')->flatten();
@endphp

{{-- ================= BREADCRUMB ================= --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 text-sm text-gray-500">
    <a href="{{ route('home') }}" class="hover:text-teal-800">Beranda</a>
    <i class="fas fa-chevron-right text-[10px] mx-2"></i>
    <a href="{{ route('kafe.index') }}" class="hover:text-teal-800">Cari Kafe</a>
    <i class="fas fa-chevron-right text-[10px] mx-2"></i>
    <a href="{{ route('kafe.show', $kafe->Id_Kafe) }}" class="hover:text-teal-800">{{ $kafe->Nama_Kafe }}</a>
    <i class="fas fa-chevron-right text-[10px] mx-2"></i>
    <span class="text-gray-800 font-medium">Reservasi</span>
</div>

{{-- ================= KEPALA KAFE ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-4">
    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-5 flex items-center gap-4">
        <img src="{{ $kafe->foto_url }}" alt="{{ $kafe->Nama_Kafe }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg object-cover shrink-0"
             onerror="this.onerror=null;this.src='{{ asset('images/kafe-default.svg') }}'">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                @if ($kafe->kategori)<span class="bg-teal-800 text-white px-3 py-1 rounded-full">{{ $kafe->kategori->Nama_Kategori }}</span>@endif
                @if ($status['buka'] !== null)
                    <span class="px-3 py-1 rounded-full bg-gray-100 {{ $status['buka'] ? 'text-emerald-700' : 'text-red-600' }}">
                        <span class="inline-block w-1.5 h-1.5 rounded-full mr-1 align-middle {{ $status['buka'] ? 'bg-emerald-500' : 'bg-red-500' }}"></span>{{ $status['teks'] }}
                    </span>
                @endif
            </div>
            <h1 class="mt-2 text-2xl sm:text-3xl font-bold truncate">Reservasi di {{ $kafe->Nama_Kafe }}</h1>
            <p class="text-sm text-gray-500 truncate"><i class="fas fa-location-dot mr-1 text-teal-800"></i>{{ $kafe->Lokasi_Kafe ?: ($kafe->Kecamatan ? $kafe->Kecamatan . ', Bogor' : 'Bogor') }}</p>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 mt-6 lg:grid lg:grid-cols-[1fr_22rem] lg:gap-8 items-start">

    {{-- ====================== KOLOM UTAMA ====================== --}}
    <div class="space-y-6 min-w-0">

        @if ($errorForm->isNotEmpty())
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
                <p class="font-semibold mb-1"><i class="fas fa-circle-exclamation mr-1"></i>Periksa kembali reservasimu</p>
                <ul class="list-disc pl-5 space-y-0.5">@foreach ($errorForm as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- ---- 1. TANGGAL ---- --}}
        <section class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4"><span class="inline-grid place-items-center w-7 h-7 rounded-full bg-teal-800 text-white text-sm mr-2">1</span>Tanggal kunjungan</h2>
            <form method="GET" action="{{ route('reservasi.create', $kafe->Id_Kafe) }}" class="flex flex-wrap items-center gap-3">
                <input type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->toDateString() }}" onchange="this.form.submit()"
                       class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                <span class="text-sm text-gray-600">{{ $tgl->translatedFormat('l, d F Y') }}</span>
                <noscript><button class="bg-gray-800 text-white px-4 py-2.5 rounded-lg">Terapkan</button></noscript>
            </form>
        </section>

        <form method="POST" action="{{ route('reservasi.store', $kafe->Id_Kafe) }}" id="formReservasi" class="space-y-6">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            {{-- ---- 2. SLOT & JUMLAH ORANG ---- --}}
            <section id="bagianSlot" class="bg-white rounded-xl shadow-sm p-6 scroll-mt-24 transition-shadow">
                <h2 class="text-xl font-bold mb-4"><span class="inline-grid place-items-center w-7 h-7 rounded-full bg-teal-800 text-white text-sm mr-2">2</span>Waktu dan jumlah orang</h2>


                @if ($slots->isEmpty())
                    <p class="text-gray-500 text-sm">Kafe ini belum membuka slot reservasi.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach ($slots as $s)
                            @php $penuh = $s->sisa_meja < 1; @endphp
                            <label class="{{ $s->tutup ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                <input type="radio" name="slot_waktu_id" value="{{ $s->id }}" class="peer sr-only" data-slot
                                       data-meja='@json($s->meja_json)' data-label="{{ $s->label }}" required
                                       @disabled($s->tutup) @checked(! $s->tutup && old('slot_waktu_id') == $s->id)>
                                <span class="block rounded-xl border-2 p-3 text-center transition
                                             {{ $penuh || $s->tutup ? 'border-gray-200 bg-gray-50' : 'border-gray-200 bg-white hover:border-emerald-400' }}
                                             peer-checked:border-teal-800 peer-checked:bg-emerald-50 peer-focus-visible:ring-2 peer-focus-visible:ring-yellow-400">
                                    <span class="block font-bold">{{ $s->label }}</span>
                                    <span class="block text-xs mt-0.5 {{ $s->tutup ? 'text-gray-500' : ($penuh ? 'text-red-600' : 'text-emerald-700') }}">
                                        @if($s->tutup)
                                            <i class="fas fa-lock mr-1"></i>Ditutup
                                        @else
                                            <i class="fas {{ $penuh ? 'fa-users-slash' : 'fa-chair' }} mr-1"></i>{{ $penuh ? 'Penuh' : 'Sisa ' . $s->sisa_meja . ' meja' }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @php $semuaTutup = $slots->every(fn ($s) => $s->tutup); @endphp
                    {{-- Pemberitahuan saat slot belum dipilih (muncul saat tombol Kirim ditekan) --}}
                    <div id="boxSlotKosong" role="alert" aria-live="assertive"
                         class="{{ $errors->has('slot_waktu_id') || $semuaTutup ? '' : 'hidden' }} mt-4 flex items-start gap-2 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">
                        <i class="fas fa-circle-exclamation mt-0.5"></i>
                        <span>{{ $semuaTutup ? 'Semua slot ditutup. Pilih tanggal lain.' : 'Pilih slot waktu dulu.' }}</span>
                    </div>

                    <div id="boxWaiting" class="hidden mt-4 bg-yellow-50 border border-yellow-200 text-yellow-900 rounded-lg p-3 text-sm">
                        <i class="fas fa-circle-info mr-1"></i>
                        Meja penuh, kamu akan masuk <strong>waiting list</strong>.
                    </div>
                    <div id="boxBesar" class="hidden mt-4 bg-red-50 border border-red-200 text-red-800 rounded-lg p-3 text-sm">
                        <i class="fas fa-triangle-exclamation mr-1"></i>
                        Maks. <strong>{{ $maksRombongan }} orang</strong> per reservasi.
                    </div>
                @endif

                <div class="mt-5">
                    <label for="jumlahOrang" class="block text-sm font-semibold mb-2">Jumlah orang</label>
                    <div class="inline-flex items-center border border-gray-300 rounded-lg overflow-hidden">
                        <button type="button" data-step="-1" data-target="jumlahOrang" class="w-10 h-10 hover:bg-gray-100" aria-label="Kurangi"><i class="fas fa-minus text-xs"></i></button>
                        <input id="jumlahOrang" type="number" name="jumlah_orang" value="{{ old('jumlah_orang', 2) }}" min="1" max="{{ max(1, $maksRombongan) }}"
                               class="w-14 h-10 text-center border-x border-gray-300 focus:outline-none [appearance:textfield]">
                        <button type="button" data-step="1" data-target="jumlahOrang" class="w-10 h-10 hover:bg-gray-100" aria-label="Tambah"><i class="fas fa-plus text-xs"></i></button>
                    </div>
                    <p id="teksRencana" class="hidden text-xs text-gray-500 mt-2 mb-0"><i class="fas fa-chair mr-1 text-teal-800"></i><span id="rencanaMeja"></span></p>
                </div>
            </section>

            {{-- ---- 3. MENU ---- --}}
            <section class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="text-xl font-bold"><span class="inline-grid place-items-center w-7 h-7 rounded-full bg-teal-800 text-white text-sm mr-2">3</span>Menu pesanan</h2>
                    @if ($menuGrup->isNotEmpty())
                        <div class="relative">
                            <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input id="cariMenu" type="search" placeholder="Cari menu..." class="pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        </div>
                    @endif
                </div>

                @forelse ($menuGrup as $kategori => $daftar)
                    <div class="mb-6 last:mb-0" data-grup-menu>
                        <h3 class="text-sm font-bold text-teal-800 mb-3">{{ $kategori }}</h3>
                        <ul class="grid sm:grid-cols-2 gap-3">
                            @foreach ($daftar as $m)
                                @php $harga = (int) round($m->Harga); @endphp
                                <li data-menu="{{ strtolower($m->Nama_Menu . ' ' . $m->Deskripsi_Menu) }}" class="flex gap-3 border rounded-lg p-3">
                                    @if ($m->Foto_Menu)
                                        <img src="{{ asset($m->Foto_Menu) }}" alt="{{ $m->Nama_Menu }}" loading="lazy" class="w-16 h-16 rounded-lg object-cover shrink-0">
                                    @endif
                                    <div class="min-w-0 flex-1 flex flex-col">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="font-semibold text-sm leading-snug">{{ $m->Nama_Menu }}
                                                @if ($m->Menu_Andalan)<span class="ml-1 text-[10px] font-semibold bg-yellow-400 text-gray-900 rounded-full px-2 py-0.5 align-middle"><i class="fas fa-fire mr-0.5"></i>Andalan</span>@endif
                                            </p>
                                            <p class="text-sm font-bold text-gray-800 shrink-0">{{ $rp($harga) }}</p>
                                        </div>
                                        @if ($m->Deskripsi_Menu)<p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $m->Deskripsi_Menu }}</p>@endif
                                        <div class="mt-auto pt-2 flex justify-end">
                                            <div class="inline-flex items-center border border-gray-300 rounded-lg overflow-hidden">
                                                <button type="button" data-step="-1" data-target="menu{{ $m->Id_Menu }}" class="w-8 h-8 hover:bg-gray-100" aria-label="Kurangi {{ $m->Nama_Menu }}"><i class="fas fa-minus text-[10px]"></i></button>
                                                <input id="menu{{ $m->Id_Menu }}" type="number" name="menu[{{ $m->Id_Menu }}]" value="{{ old('menu.' . $m->Id_Menu, 0) }}"
                                                       min="0" max="50" data-qty data-harga="{{ $harga }}" data-nama="{{ $m->Nama_Menu }}"
                                                       class="w-11 h-8 text-center text-sm border-x border-gray-300 focus:outline-none [appearance:textfield]" aria-label="Jumlah {{ $m->Nama_Menu }}">
                                                <button type="button" data-step="1" data-target="menu{{ $m->Id_Menu }}" class="w-8 h-8 hover:bg-gray-100" aria-label="Tambah {{ $m->Nama_Menu }}"><i class="fas fa-plus text-[10px]"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-gray-500 text-sm">Menu belum tersedia.</p>
                @endforelse
                <p id="menuKosong" class="hidden text-sm text-gray-500">Menu tidak ditemukan.</p>
            </section>
        </form>
    </div>

    {{-- ====================== RINGKASAN ====================== --}}
    <aside class="mt-6 lg:mt-0 lg:sticky lg:top-24">
        <div class="bg-white rounded-xl shadow-md p-5">
            <h2 class="text-lg font-bold">Ringkasan pesanan</h2>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-calendar w-5 text-teal-800"></i>Tanggal</dt><dd class="font-medium text-right">{{ $tgl->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-clock w-5 text-teal-800"></i>Slot</dt><dd class="font-medium text-right" id="ringSlot">Belum dipilih</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-users w-5 text-teal-800"></i>Jumlah orang</dt><dd class="font-medium" id="ringOrang">2</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-500"><i class="fas fa-chair w-5 text-teal-800"></i>Meja</dt><dd class="font-medium text-right" id="ringMeja">-</dd></div>
            </dl>

            <ul id="ringItem" class="mt-4 border-t pt-3 space-y-1.5 text-sm text-gray-700"></ul>
            <p id="ringKosong" class="mt-4 border-t pt-3 text-sm text-gray-400">Belum ada menu dipilih.</p>

            <div class="mt-4 border-t pt-3 space-y-1.5 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Total pesanan</span><strong id="total">Rp 0</strong></div>
                <div class="flex justify-between items-end"><span class="text-gray-500">DP 30%</span><strong id="dp" class="text-xl text-teal-800">Rp 0</strong></div>
            </div>

            <button type="submit" form="formReservasi" id="btnKirim" @disabled($slots->isEmpty())
                    class="mt-5 w-full bg-gray-800 text-white py-3 rounded-lg font-semibold hover:bg-gray-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                Kirim Reservasi
            </button>
            <p class="mt-3 text-xs text-gray-500 leading-relaxed">
                Bayar DP setelah disetujui kafe. Batal maks. H-1.
            </p>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const rp = n => 'Rp ' + n.toLocaleString('id-ID');
    const qty = [...document.querySelectorAll('[data-qty]')];
    const orang = document.getElementById('jumlahOrang');

    function hitung() {
        let t = 0;
        const ul = document.getElementById('ringItem');
        ul.innerHTML = '';
        qty.forEach(i => {
            const n = Math.max(0, parseInt(i.value) || 0);
            if (!n) return;
            t += n * i.dataset.harga;
            const li = document.createElement('li');
            li.className = 'flex justify-between gap-3';
            li.innerHTML = '<span class="truncate"></span><span class="shrink-0"></span>';
            li.children[0].textContent = n + ' × ' + i.dataset.nama;
            li.children[1].textContent = rp(n * i.dataset.harga);
            ul.appendChild(li);
        });
        ul.classList.toggle('hidden', !ul.children.length);
        document.getElementById('ringKosong').classList.toggle('hidden', !!ul.children.length);
        document.getElementById('total').textContent = rp(t);
        document.getElementById('dp').textContent = rp(Math.round(t * 0.3));
        document.getElementById('ringOrang').textContent = orang.value || '-';
    }

    // Sama dengan App\Services\AlokasiMeja (pratinjau; keputusan akhir di server saat kafe menyetujui)
    const MAKS_GABUNG = {{ \App\Services\AlokasiMeja::MAKS_GABUNG }};
    const MAKS_ROMBONGAN = {{ $maksRombongan }};
    function rencanakan(meja, orang) {
        meja = meja.filter(m => m.sisa > 0 && m.kapasitas > 0);
        let terbaik = null;
        const coba = pilih => {
            let kursi = 0, n = 0, maks = 0;
            pilih.forEach((j, i) => { if (!j) return; kursi += meja[i].kapasitas * j; n += j; maks = Math.max(maks, meja[i].kapasitas); });
            if (kursi < orang) return;
            const v = [kursi - orang, n, maks];
            if (!terbaik || v[0] < terbaik.v[0] || (v[0] === terbaik.v[0] && (v[1] < terbaik.v[1] || (v[1] === terbaik.v[1] && v[2] < terbaik.v[2]))))
                terbaik = { v, pilih: [...pilih] };
        };
        meja.forEach((m, i) => { const p = meja.map(() => 0); p[i] = 1; coba(p); });
        const gabung = meja.map((m, i) => m.gabung ? i : -1).filter(i => i >= 0);
        const susun = (pilih, mulai, sisa) => {
            if (pilih.reduce((a, b) => a + b, 0) >= 2) coba(pilih);
            if (!sisa) return;
            for (let k = mulai; k < gabung.length; k++) {
                const i = gabung[k];
                if (pilih[i] >= meja[i].sisa) continue;
                const baru = [...pilih]; baru[i]++;
                susun(baru, k, sisa - 1);
            }
        };
        susun(meja.map(() => 0), 0, MAKS_GABUNG);
        if (!terbaik) return null;
        return terbaik.pilih.map((j, i) => j ? j + ' ' + meja[i].nama : null).filter(Boolean).join(' + ');
    }

    function cekSlot() {
        const n = Math.max(1, parseInt(orang.value) || 1);
        const pilih = document.querySelector('[data-slot]:checked');
        const besar = n > MAKS_ROMBONGAN;
        const rencana = pilih && !besar ? rencanakan(JSON.parse(pilih.dataset.meja), n) : null;
        const kurang = pilih && !besar && !rencana;
        const box = document.getElementById('boxWaiting');
        if (box) box.classList.toggle('hidden', !kurang);
        const boxBesar = document.getElementById('boxBesar');
        if (boxBesar) boxBesar.classList.toggle('hidden', !besar);
        document.getElementById('rencanaMeja').textContent = rencana || '';
        document.getElementById('teksRencana').classList.toggle('hidden', !rencana);
        document.getElementById('ringMeja').textContent = besar ? 'Terlalu besar' : (rencana || (kurang ? 'Waiting list' : '-'));
        const ring = document.getElementById('ringSlot');
        ring.textContent = pilih ? pilih.dataset.label + (kurang ? ' (waiting list)' : '') : 'Belum dipilih';
        ring.classList.toggle('text-red-600', !pilih && tandaiSlot);
        if (pilih) tampilkanSlotKosong(false);
    }

    // Pemberitahuan slot belum dipilih. Radio slot tersembunyi (sr-only), jadi pesan bawaan
    // browser untuk "required" tidak terlihat; ganti dengan pemberitahuan di bagian slot.
    let tandaiSlot = false;
    const bagianSlot = document.getElementById('bagianSlot');
    const boxSlotKosong = document.getElementById('boxSlotKosong');
    function tampilkanSlotKosong(tampil) {
        tandaiSlot = tampil;
        if (boxSlotKosong) boxSlotKosong.classList.toggle('hidden', !tampil);
        bagianSlot.classList.toggle('ring-2', tampil);
        bagianSlot.classList.toggle('ring-red-300', tampil);
        document.getElementById('ringSlot').classList.toggle('text-red-600', tampil);
    }
    let sudahGulir = false;
    document.querySelectorAll('[data-slot]').forEach(i => i.addEventListener('invalid', e => {
        e.preventDefault();                    // sembunyikan tooltip bawaan browser
        tampilkanSlotKosong(true);
        if (!sudahGulir) {                     // event "invalid" terpicu untuk tiap radio, gulir sekali saja
            sudahGulir = true;
            bagianSlot.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => sudahGulir = false, 500);
        }
    }));

    // tombol tambah / kurang
    document.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => {
        const el = document.getElementById(b.dataset.target);
        const v = (parseInt(el.value) || 0) + parseInt(b.dataset.step);
        el.value = Math.min(+el.max, Math.max(+el.min, v));
        el.dispatchEvent(new Event('input'));
    }));
    qty.forEach(i => i.addEventListener('input', hitung));
    orang.addEventListener('input', () => { hitung(); cekSlot(); });
    document.querySelectorAll('[data-slot]').forEach(i => i.addEventListener('change', cekSlot));

    // cari menu
    const cari = document.getElementById('cariMenu');
    if (cari) cari.addEventListener('input', () => {
        const kata = cari.value.trim().toLowerCase();
        let ada = 0;
        document.querySelectorAll('[data-grup-menu]').forEach(g => {
            let n = 0;
            g.querySelectorAll('[data-menu]').forEach(li => { const c = li.dataset.menu.includes(kata); li.classList.toggle('hidden', !c); if (c) n++; });
            g.classList.toggle('hidden', n === 0); ada += n;
        });
        document.getElementById('menuKosong').classList.toggle('hidden', ada > 0);
    });

    hitung(); cekSlot();
})();
</script>
@endpush
