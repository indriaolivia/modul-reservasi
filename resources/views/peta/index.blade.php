@extends('layouts.app')
@section('title', 'Peta Kafe Terdekat - TENO')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .pin { width: 38px; height: 38px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: grid; place-items: center;
           background: #115e59; border: 3px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,.3); }
    .pin i { transform: rotate(45deg); color: #facc15; font-size: 14px; }
    .pin.tutup { background: #6b7280; }
    .pin.aktif { background: #059669; transform: rotate(-45deg) scale(1.2); }
    .saya { width: 18px; height: 18px; border-radius: 50%; background: #059669; border: 3px solid #fff; box-shadow: 0 0 0 2px #059669; position: relative; }
    .saya::after { content: ''; position: absolute; inset: -3px; border-radius: 50%; background: rgba(5,150,105,.45); animation: radar 2s infinite; }
    @keyframes radar { 0% { transform: scale(1); opacity: .9; } 100% { transform: scale(5); opacity: 0; } }
    .leaflet-popup-content-wrapper { padding: 0; overflow: hidden; border-radius: 14px; }
    .leaflet-popup-content { margin: 0; width: 250px !important; }
</style>
@endpush

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 pt-8">
    <h1 class="text-3xl sm:text-4xl font-bold text-center">Peta Kafe Terdekat</h1>
    <p class="text-center text-gray-500 mt-2">Tekan <b>Scan Radar</b> untuk memunculkan kafe di sekitarmu, urut dari yang terdekat.</p>

    {{-- kontrol --}}
    <div class="mt-6 bg-white rounded-xl shadow-md p-4 flex flex-wrap items-center gap-3 justify-center">
        <button id="btnLokasi" type="button" class="bg-gray-800 text-white px-5 py-2.5 rounded-lg font-medium hover:bg-gray-700 transition">
            <i class="fas fa-location-crosshairs mr-2"></i><span id="lblLokasi">Gunakan lokasi saya</span>
        </button>
        <label class="flex items-center gap-2 text-sm text-gray-600">
            Radius
            <select id="selRadius" class="border border-gray-300 rounded-lg px-3 py-2 bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                <option value="500">500 m</option>
                <option value="1000">1 km</option>
                <option value="2000" selected>2 km</option>
                <option value="3000">3 km</option>
                <option value="5000">5 km</option>
            </select>
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
            <input id="cbBuka" type="checkbox" class="accent-teal-800 w-4 h-4"> Buka sekarang
        </label>
        <button id="btnRadar" type="button" class="bg-emerald-600 text-white px-5 py-2.5 rounded-lg font-medium hover:bg-emerald-700 transition">
            <i class="fas fa-satellite-dish mr-2"></i>Scan Radar
        </button>
        <button id="btnTips" type="button" class="text-sm text-gray-500 hover:text-teal-800 underline underline-offset-2">Tips</button>
    </div>
    <p id="status" class="text-center text-sm text-gray-500 mt-3 min-h-[1.25rem]"></p>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-4">
    <div class="lg:grid lg:grid-cols-[22rem_1fr] gap-6">
        {{-- daftar --}}
        <aside class="bg-white rounded-xl shadow-md overflow-hidden order-2 lg:order-1 mt-6 lg:mt-0 flex flex-col lg:h-[36rem]">
            <div class="px-4 py-3 border-b flex items-center justify-between">
                <span class="font-bold"><span id="jumlah">0</span> kafe</span>
                <span id="infoUrut" class="text-xs text-gray-500">Belum dipindai</span>
            </div>
            <ul id="daftar" class="flex-1 overflow-y-auto divide-y max-h-[28rem] lg:max-h-none"></ul>
            <p id="kosong" class="p-8 text-center text-gray-500 text-sm"></p>
        </aside>

        {{-- peta --}}
        <div class="order-1 lg:order-2">
            <div id="map" class="rounded-2xl shadow-xl border-2 border-emerald-600/30 h-[26rem] lg:h-[36rem]"></div>
        </div>
    </div>
</section>

{{-- tips pertama kali buka peta --}}
<div id="tips" class="hidden fixed inset-0 z-[2000] bg-black/50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tipsJudul">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full overflow-hidden">
        <div class="bg-gradient-to-r from-teal-800 to-emerald-600 text-white px-6 py-5 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-white/15 grid place-items-center">
                <i class="fas fa-satellite-dish text-2xl text-yellow-400"></i>
            </div>
            <h2 id="tipsJudul" class="mt-3 text-xl font-bold">Tips</h2>
        </div>
        <div class="px-6 py-5 text-center">
            <p class="text-lg font-semibold text-gray-800">Scan untuk melihat kafe terdekat</p>
            <p class="mt-2 text-sm text-gray-500">Peta masih kosong. Tekan tombol <b>Scan Radar</b>, lalu kafe di sekitarmu muncul saat radar menyapu. Aktifkan lokasi agar jaraknya akurat.</p>
            <div class="mt-5 flex flex-col gap-2">
                <button id="tipsScan" type="button" class="bg-emerald-600 text-white px-5 py-2.5 rounded-lg font-medium hover:bg-emerald-700 transition">
                    <i class="fas fa-satellite-dish mr-2"></i>Scan sekarang
                </button>
                <button id="tipsTutup" type="button" class="text-sm text-gray-500 hover:text-gray-800 py-1">Nanti saja</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const KAFE = @json($titik);
    const PUSAT = @json($pusat);
    const awal = @json($f['lat'] !== null ? [$f['lat'], $f['lng']] : null);

    const map = L.map('map').setView(PUSAT, 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);

    let ref = awal ? { lat: +awal[0], lng: +awal[1], nyata: true } : { lat: PUSAT[0], lng: PUSAT[1], nyata: false };
    let userMarker = null, lingkaran = null, radarCircle = null, radarTimer = null;
    const markers = {};
    let dipindai = false;   // kafe baru tampil setelah Scan Radar dijalankan

    const el = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtJarak = (m) => m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(1).replace('.', ',') + ' km';

    function jarak(k) { return map.distance([ref.lat, ref.lng], [k.lat, k.lng]); }

    function popup(k, d) {
        const rute = 'https://www.google.com/maps/dir/?api=1&destination=' + k.lat + ',' + k.lng;
        return `<div>
            <img src="${esc(k.foto)}" alt="" style="width:100%;height:120px;object-fit:cover" onerror="this.style.display='none'">
            <div style="padding:12px">
                <div style="font-weight:700;font-size:15px;line-height:1.3">${esc(k.nama)}</div>
                <div style="font-size:12px;color:#6b7280;margin-top:2px">${esc(k.kategori || '')}</div>
                <div style="display:flex;gap:10px;align-items:center;margin-top:8px;font-size:12px">
                    <span style="color:#16a34a;font-weight:700">&#9733; ${k.rating ? Number(k.rating).toFixed(1) : '-'}</span>
                    <span style="font-weight:600;color:#115e59">${fmtJarak(d)}</span>
                    <span style="color:${k.buka ? '#059669' : '#dc2626'}">${esc(k.statusTeks)}</span>
                </div>
                <div style="display:flex;gap:8px;margin-top:10px">
                    <a href="${esc(k.url)}" style="flex:1;text-align:center;background:#1f2937;color:#fff;padding:8px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none">Detail</a>
                    <a href="${rute}" target="_blank" rel="noopener" style="flex:1;text-align:center;border:1px solid #1f2937;color:#1f2937;padding:7px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none">Rute</a>
                </div>
            </div></div>`;
    }

    function ikon(k) {
        return L.divIcon({ className: '', iconSize: [38, 38], iconAnchor: [19, 38], popupAnchor: [0, -34],
            html: `<div class="pin ${k.buka === false ? 'tutup' : ''}"><i class="fas fa-mug-hot"></i></div>` });
    }

    function pasangUser() {
        if (userMarker) map.removeLayer(userMarker);
        userMarker = L.marker([ref.lat, ref.lng], { zIndexOffset: 1000, icon: L.divIcon({ className: '', iconSize: [18, 18], html: '<div class="saya"></div>' }) })
            .addTo(map).bindTooltip(ref.nyata ? 'Lokasimu' : 'Titik pusat (Kota Bogor)');
    }

    // maxR: radius radar yang sedang berjalan (null = pakai radius pilihan)
    function render(maxR = null) {
        const radius = +el('selRadius').value || 2000;
        const batas = maxR !== null ? maxR : radius;
        const bukaSaja = el('cbBuka').checked;

        const daftar = (dipindai || maxR !== null)
            ? KAFE.map(k => ({ k, d: jarak(k) }))
                .filter(x => x.d <= batas && (!bukaSaja || x.k.buka === true))
                .sort((a, b) => a.d - b.d)
            : [];

        // marker
        Object.values(markers).forEach(m => map.removeLayer(m));
        Object.keys(markers).forEach(i => delete markers[i]);
        daftar.forEach(({ k, d }) => {
            markers[k.id] = L.marker([k.lat, k.lng], { icon: ikon(k) }).addTo(map).bindPopup(popup(k, d), { closeButton: true });
        });

        // lingkaran radius pilihan
        if (lingkaran) { map.removeLayer(lingkaran); lingkaran = null; }
        if (dipindai && maxR === null) lingkaran = L.circle([ref.lat, ref.lng], { radius, color: '#059669', weight: 1.5, fillColor: '#10b981', fillOpacity: .08 }).addTo(map);

        // daftar samping
        el('jumlah').textContent = daftar.length;
        el('kosong').classList.toggle('hidden', daftar.length > 0);
        el('kosong').textContent = (dipindai || maxR !== null)
            ? 'Tidak ada kafe dalam radius ini. Coba perbesar radius lalu scan lagi.'
            : 'Belum ada kafe di peta. Tekan Scan Radar untuk melihat kafe terdekat.';
        el('infoUrut').textContent = !(dipindai || maxR !== null) ? 'Belum dipindai' : (ref.nyata ? 'Terdekat dari lokasimu' : 'Terdekat dari titik pusat');
        el('daftar').innerHTML = daftar.map(({ k, d }) => `
            <li>
                <button type="button" data-id="${k.id}" class="w-full text-left flex gap-3 p-3 hover:bg-gray-50 transition">
                    <img src="${esc(k.foto)}" alt="" class="w-16 h-16 rounded-lg object-cover shrink-0" onerror="this.style.visibility='hidden'">
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-sm truncate">${esc(k.nama)}</span>
                        <span class="block text-xs text-gray-500 truncate">${esc(k.alamat || '')}</span>
                        <span class="mt-1 flex items-center gap-3 text-xs">
                            <span class="font-bold text-green-600">&#9733; ${k.rating ? Number(k.rating).toFixed(1) : '-'}</span>
                            <span class="font-semibold text-teal-800">${fmtJarak(d)}</span>
                            <span class="${k.buka ? 'text-emerald-600' : 'text-red-500'}">${k.buka ? 'Buka' : 'Tutup'}</span>
                        </span>
                    </span>
                </button>
            </li>`).join('');
        return daftar;
    }

    el('daftar').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-id]');
        if (!b) return;
        const m = markers[b.dataset.id];
        if (m) { map.flyTo(m.getLatLng(), 17, { duration: .6 }); setTimeout(() => m.openPopup(), 650); }
        if (window.innerWidth < 1024) el('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    function fit() {
        const pts = Object.values(markers).map(m => m.getLatLng()); pts.push([ref.lat, ref.lng]);
        if (pts.length > 1) map.fitBounds(L.latLngBounds(pts).pad(.15), { maxZoom: 17 }); else map.setView([ref.lat, ref.lng], 16);
    }

    function setLokasi(lat, lng, nyata) {
        ref = { lat, lng, nyata };
        dipindai = false;   // posisi berubah: hasil lama dibersihkan, scan ulang
        pasangUser(); render(); fit();
        el('lblLokasi').textContent = nyata ? 'Lokasi aktif' : 'Gunakan lokasi saya';
        el('status').textContent = nyata ? 'Lokasimu ditemukan. Tekan Scan Radar untuk melihat kafe terdekat.' : 'Memakai titik pusat Kota Bogor. Tekan Scan Radar untuk melihat kafe terdekat.';
        try { if (nyata) localStorage.setItem('teno_loc', JSON.stringify({ lat, lng })); } catch (e) {}
    }

    el('btnLokasi').addEventListener('click', () => {
        if (!navigator.geolocation) { window.toast('Peramban tidak mendukung lokasi', false); return; }
        el('lblLokasi').textContent = 'Mencari lokasi...';
        navigator.geolocation.getCurrentPosition(
            p => setLokasi(p.coords.latitude, p.coords.longitude, true),
            () => { el('lblLokasi').textContent = 'Gunakan lokasi saya'; window.toast('Izin lokasi ditolak. Memakai titik pusat Kota Bogor.', false); setLokasi(PUSAT[0], PUSAT[1], false); },
            { enableHighAccuracy: true, timeout: 10000 });
    });

    el('selRadius').addEventListener('change', () => { if (dipindai) { render(); fit(); } });
    el('cbBuka').addEventListener('change', () => { if (dipindai) { render(); fit(); } });

    // ---- scan radar: lingkaran melebar dan kafe muncul saat tersapu ----
    el('btnRadar').addEventListener('click', () => {
        clearInterval(radarTimer);
        if (radarCircle) map.removeLayer(radarCircle);
        const target = +el('selRadius').value || 2000;
        dipindai = false;
        const sapuan = 2200, mulai = performance.now();
        map.setView([ref.lat, ref.lng], target > 2500 ? 14 : 15);
        el('status').textContent = 'Memindai radius ' + fmtJarak(target) + '...';
        radarCircle = L.circle([ref.lat, ref.lng], { radius: 1, color: '#84cc16', weight: 2, fillColor: '#84cc16', fillOpacity: .15 }).addTo(map);
        radarTimer = setInterval(() => {
            const t = Math.min(1, (performance.now() - mulai) / sapuan);
            const r = target * t;
            radarCircle.setRadius(r);
            const n = render(r).length;
            if (t >= 1) {
                clearInterval(radarTimer);
                el('status').textContent = 'Pemindaian selesai: ' + n + ' kafe dalam radius ' + fmtJarak(target) + '.';
                if (radarCircle) { map.removeLayer(radarCircle); radarCircle = null; }
                dipindai = true; render(); fit();
            }
        }, 90);
    });

    // awal
    pasangUser(); render(); fit();
    if (ref.nyata) el('lblLokasi').textContent = 'Lokasi aktif';
    else {
        let t = null; try { t = JSON.parse(localStorage.getItem('teno_loc')); } catch (e) {}
        if (t) setLokasi(+t.lat, +t.lng, true);
        else el('status').textContent = 'Memakai titik pusat Kota Bogor. Tekan Scan Radar untuk melihat kafe terdekat.';
    }
    setTimeout(() => map.invalidateSize(), 300);

    // ---- tips: tampil saat peta pertama kali dibuka ----
    function tutupTips() {
        el('tips').classList.add('hidden');
        try { localStorage.setItem('teno_peta_tips', '1'); } catch (e) {}
    }
    let sudahLihat = false;
    try { sudahLihat = localStorage.getItem('teno_peta_tips') === '1'; } catch (e) {}
    if (!sudahLihat) el('tips').classList.remove('hidden');
    el('btnTips').addEventListener('click', () => el('tips').classList.remove('hidden'));
    el('tipsTutup').addEventListener('click', tutupTips);
    el('tipsScan').addEventListener('click', () => { tutupTips(); el('btnRadar').click(); });
    el('tips').addEventListener('click', (e) => { if (e.target === el('tips')) tutupTips(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupTips(); });
})();
</script>
@endpush
