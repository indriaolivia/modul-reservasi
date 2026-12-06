@extends('layouts.app')
@section('title', 'Cari Kafe - TENO')

@section('content')
@php
    // tautan untuk menghapus satu filter dari chip
    $tanpa = function (string $kunci, $nilai = null) {
        $q = request()->query();
        unset($q['page']);
        if ($nilai !== null && is_array($q[$kunci] ?? null)) {
            $q[$kunci] = array_values(array_filter($q[$kunci], fn ($v) => (string) $v !== (string) $nilai));
            if (! $q[$kunci]) unset($q[$kunci]);
        } else {
            unset($q[$kunci]);
        }
        if ($kunci === 'jarak_km' || $kunci === 'lat') { unset($q['jarak_km']); }
        return route('kafe.index', $q);
    };

    $chips = [];
    if ($f['q'] !== '') $chips[] = ['"' . $f['q'] . '"', $tanpa('q')];
    if ($f['tujuan']) $chips[] = [$tujuanList->firstWhere('Id_Tujuan', $f['tujuan'])->Nama_Tujuan ?? 'Tujuan', $tanpa('tujuan')];
    if ($f['budget']) $chips[] = [$budgetList[$f['budget']] ?? 'Budget', $tanpa('budget')];
    foreach ($f['fasilitas'] as $id) { $x = $fasilitasGrup->flatten()->firstWhere('Id_Fasilitas', $id); if ($x) $chips[] = [$x->Nama_Fasilitas, $tanpa('fasilitas', $id)]; }
    foreach ($f['kategori'] as $id) { $x = $kategoriList->firstWhere('Id_Kategori_Kafe', $id); if ($x) $chips[] = [$x->Nama_Kategori, $tanpa('kategori', $id)]; }
    foreach ($f['kecamatan'] as $kc) $chips[] = [$kc, $tanpa('kecamatan', $kc)];
    if ($f['rating_min']) $chips[] = ['Rating ' . str_replace('.', ',', $f['rating_min']) . '+', $tanpa('rating_min')];
    if ($f['jarak_km'] && $f['lat'] !== null) $chips[] = ['Dalam ' . (int) $f['jarak_km'] . ' km', $tanpa('jarak_km')];
    if ($f['buka_sekarang']) $chips[] = ['Buka sekarang', $tanpa('buka_sekarang')];
    if ($f['meja_tersedia']) $chips[] = ['Meja tersedia', $tanpa('meja_tersedia')];

    $namaKriteria = ['preferensi' => 'Preferensi', 'rating' => 'Rating', 'jarak' => 'Jarak', 'meja' => 'Meja'];
@endphp

{{-- ===== HEADER PENCARIAN ===== --}}
<section class="bg-white border-b">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        <h1 class="text-3xl sm:text-4xl font-bold text-center">Temukan Kafe Kesukaanmu</h1>
        <p class="text-center text-gray-500 mt-2">Atur preferensi, kami urutkan kafe di Bogor yang paling cocok untukmu.</p>

        <form id="formCari" method="GET" action="{{ route('kafe.index') }}" class="mt-6 max-w-2xl mx-auto relative">
            @foreach (['tujuan', 'budget', 'rating_min', 'jarak_km', 'lat', 'lng', 'urut'] as $nm)
                @if (request()->filled($nm)) <input type="hidden" name="{{ $nm }}" value="{{ request($nm) }}"> @endif
            @endforeach
            @foreach (['fasilitas', 'kategori', 'kecamatan'] as $nm)
                @foreach ((array) request($nm, []) as $v) <input type="hidden" name="{{ $nm }}[]" value="{{ $v }}"> @endforeach
            @endforeach
            @foreach (['buka_sekarang', 'meja_tersedia', 'fasilitas_wajib'] as $nm)
                @if (request()->filled($nm)) <input type="hidden" name="{{ $nm }}" value="1"> @endif
            @endforeach
            <input type="hidden" name="kirim" value="1">
            <i class="fas fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Cari nama kafe, alamat, atau suasana..."
                   class="w-full pl-11 pr-28 py-3.5 rounded-full border border-gray-300 shadow-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            <button class="absolute right-1.5 top-1/2 -translate-y-1/2 bg-gray-800 text-white px-5 py-2 rounded-full font-medium hover:bg-gray-700 transition">Cari</button>
        </form>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div class="lg:grid lg:grid-cols-[19rem_1fr] lg:gap-8 items-start">

        {{-- ===== SIDEBAR FILTER (desktop) ===== --}}
        <aside class="hidden lg:block sticky top-24 bg-white rounded-xl shadow-md p-5 max-h-[calc(100vh-7rem)] overflow-y-auto">
            @include('partials.filter')
        </aside>

        <div>
            {{-- tombol filter mobile --}}
            <button id="btnFilterMobile" type="button"
                    class="lg:hidden w-full mb-4 bg-white rounded-lg shadow px-4 py-3 flex items-center justify-between font-semibold">
                <span><i class="fas fa-sliders mr-2 text-teal-800"></i>Preferensi dan filter</span>
                @if ($jumlahAktif) <span class="bg-teal-800 text-white text-xs rounded-full px-2 py-0.5">{{ $jumlahAktif }}</span> @endif
            </button>

            {{-- bar hasil --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <p class="text-gray-600">
                    <span class="font-bold text-gray-900">{{ $total }}</span> kafe ditemukan
                </p>
                <div class="flex items-center gap-2 text-sm">
                    <label for="selUrut" class="text-gray-500">Urutkan</label>
                    <select id="selUrut" class="border border-gray-300 rounded-lg px-3 py-2 bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @foreach ($urutList as $kode => $label)
                            <option value="{{ $kode }}" @selected($f['urut'] === $kode) @disabled($kode === 'terdekat' && $f['lat'] === null)>{{ $label }}{{ $kode === 'terdekat' && $f['lat'] === null ? ' (aktifkan lokasi)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- chip filter aktif --}}
            @if ($chips)
                <div class="flex flex-wrap items-center gap-2 mb-5">
                    @foreach ($chips as [$label, $url])
                        <a href="{{ $url }}" class="inline-flex items-center gap-1.5 bg-teal-800 text-white text-xs font-medium pl-3 pr-2 py-1.5 rounded-full hover:bg-teal-700 transition" title="Hapus filter">
                            {{ $label }} <i class="fas fa-xmark opacity-80"></i>
                        </a>
                    @endforeach
                    <a href="{{ route('kafe.index') }}" class="text-xs text-red-600 hover:underline ml-1">Hapus semua</a>
                </div>
            @endif

            {{-- penjelasan skor --}}
            @if ($adaPreferensi)
                <details class="mb-5 bg-white rounded-lg shadow-sm border-l-4 border-emerald-600">
                    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold flex items-center justify-between">
                        <span><i class="fas fa-bullseye text-emerald-600 mr-2"></i>Kafe diurutkan berdasarkan skor kecocokan</span>
                        <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                    </summary>
                    <div class="px-4 pb-4 text-sm text-gray-600">
                        <p class="mb-2">Skor <b>S = W1&middot;P + W2&middot;R + W3&middot;J + W4&middot;M</b> dihitung dari kecocokan preferensi (P), rating (R), jarak (J), dan ketersediaan meja (M).</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($bobot as $krit => $w)
                                <span class="bg-gray-100 rounded-md px-2.5 py-1 text-xs"><b>{{ $namaKriteria[$krit] ?? $krit }}</b> {{ round($w * 100) }}%</span>
                            @endforeach
                        </div>
                        @if ($f['lat'] === null)
                            <p class="text-xs text-gray-500 mt-2">Aktifkan lokasi agar jarak ikut dihitung.</p>
                        @endif
                    </div>
                </details>
            @endif

            {{-- hasil --}}
            @if ($kafe->count())
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach ($kafe as $k)
                        @include('partials.kartu-kafe', ['k' => $k, 'tampilSkor' => $adaPreferensi, 'favoritIds' => $favoritIds])
                    @endforeach
                </div>
                <div class="mt-10">{{ $kafe->links() }}</div>
            @else
                <div class="bg-white rounded-xl shadow-sm py-16 px-6 text-center">
                    <i class="fas fa-mug-saucer text-5xl text-gray-300"></i>
                    <h2 class="mt-4 text-xl font-semibold">Kafe tidak ditemukan</h2>
                    <p class="text-gray-500 mt-1">Coba kurangi filter atau ubah kata kunci pencarian.</p>
                    <a href="{{ route('kafe.index') }}" class="inline-block mt-5 bg-gray-800 text-white px-5 py-2.5 rounded-lg hover:bg-gray-700 transition">Reset pencarian</a>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- ===== LACI FILTER (mobile) ===== --}}
<div id="laci" class="fixed inset-0 z-[70] hidden">
    <div id="laciBg" class="absolute inset-0 bg-black/50"></div>
    <div class="absolute inset-x-0 bottom-0 max-h-[88vh] overflow-y-auto bg-white rounded-t-2xl p-5 pb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold">Preferensi dan filter</h2>
            <button id="laciTutup" type="button" class="w-9 h-9 text-xl text-gray-500" aria-label="Tutup"><i class="fas fa-xmark"></i></button>
        </div>
        <div id="laciIsi"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('formFilter');
    let timer;

    // kirim otomatis setelah filter diubah
    function kirimNanti() { clearTimeout(timer); timer = setTimeout(() => form.requestSubmit(), 450); }
    form.addEventListener('change', kirimNanti);

    // urutan
    document.getElementById('selUrut').addEventListener('change', (e) => {
        document.getElementById('inUrut').value = e.target.value;
        form.requestSubmit();
    });

    // ---- lokasi pengguna ----
    const inLat = document.getElementById('inLat'), inLng = document.getElementById('inLng');
    const simpan = (lat, lng) => { try { localStorage.setItem('teno_loc', JSON.stringify({ lat, lng })); } catch (e) {} };
    const baca = () => { try { return JSON.parse(localStorage.getItem('teno_loc')); } catch (e) { return null; } };

    document.getElementById('btnLokasi').addEventListener('click', () => {
        const lbl = document.getElementById('lblLokasi');
        if (!navigator.geolocation) { window.toast('Peramban tidak mendukung lokasi', false); return; }
        lbl.textContent = 'Mencari lokasi...';
        navigator.geolocation.getCurrentPosition((p) => {
            inLat.value = p.coords.latitude.toFixed(6);
            inLng.value = p.coords.longitude.toFixed(6);
            simpan(inLat.value, inLng.value);
            sessionStorage.setItem('teno_loc_dipakai', '1');
            form.requestSubmit();
        }, () => {
            lbl.textContent = 'Gunakan lokasi saya';
            window.toast('Izin lokasi ditolak. Aktifkan lokasi di peramban.', false);
        }, { enableHighAccuracy: true, timeout: 10000 });
    });
    document.getElementById('btnHapusLokasi').addEventListener('click', () => {
        try { localStorage.removeItem('teno_loc'); } catch (e) {}
        inLat.value = ''; inLng.value = '';
        document.getElementById('jarakKm').value = '';
        form.requestSubmit();
    });

    // pakai lokasi tersimpan sekali per sesi
    const url = new URL(location.href);
    const tersimpan = baca();
    if (!url.searchParams.get('lat') && tersimpan && !sessionStorage.getItem('teno_loc_dipakai')) {
        sessionStorage.setItem('teno_loc_dipakai', '1');
        url.searchParams.set('lat', tersimpan.lat); url.searchParams.set('lng', tersimpan.lng);
        location.replace(url.toString());
    }

    // ---- laci filter mobile: pindahkan form saat dibuka ----
    const laci = document.getElementById('laci'), isi = document.getElementById('laciIsi');
    const aside = document.querySelector('aside');
    function buka() { isi.appendChild(form); laci.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
    function tutup() { aside.appendChild(form); laci.classList.add('hidden'); document.body.style.overflow = ''; }
    document.getElementById('btnFilterMobile').addEventListener('click', buka);
    document.getElementById('laciTutup').addEventListener('click', tutup);
    document.getElementById('laciBg').addEventListener('click', tutup);
})();
</script>
@endpush
