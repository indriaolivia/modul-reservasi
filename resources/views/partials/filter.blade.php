{{-- Panel preferensi + filter. Variabel: $f dan semua opsi dari KafeController::opsiFilter() --}}
@php
    $chip = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-sm cursor-pointer select-none transition
             border-gray-300 text-gray-700 hover:border-teal-800
             peer-checked:bg-teal-800 peer-checked:border-teal-800 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-yellow-400';
    $judul = 'flex items-center justify-between cursor-pointer list-none text-sm font-bold text-gray-800 py-1';
@endphp

<form id="formFilter" method="GET" action="{{ route('kafe.index') }}" class="space-y-6">
    <input type="hidden" name="kirim" value="1">
    <input type="hidden" name="lat" id="inLat" value="{{ $f['lat'] }}">
    <input type="hidden" name="lng" id="inLng" value="{{ $f['lng'] }}">
    <input type="hidden" name="q" value="{{ $f['q'] }}" id="inQ">
    <input type="hidden" name="urut" value="{{ $f['urut'] }}" id="inUrut">

    {{-- ================= PREFERENSI ================= --}}
    <section>
        <h3 class="text-xs font-bold uppercase tracking-wider text-teal-800 mb-3">
            <i class="fas fa-sliders mr-1"></i> Preferensi saya
        </h3>

        {{-- tujuan --}}
        <div class="mb-5">
            <p class="text-sm font-bold mb-2">Tujuan kunjungan</p>
            <div class="flex flex-wrap gap-2">
                <label>
                    <input type="radio" name="tujuan" value="" class="peer sr-only" @checked(! $f['tujuan'])>
                    <span class="{{ $chip }}">Semua</span>
                </label>
                @foreach ($tujuanList as $t)
                    <label title="{{ $t->Deskripsi }}">
                        <input type="radio" name="tujuan" value="{{ $t->Id_Tujuan }}" class="peer sr-only" @checked($f['tujuan'] === $t->Id_Tujuan)>
                        <span class="{{ $chip }}"><i class="fas {{ $t->Ikon ?: 'fa-mug-hot' }} text-xs"></i>{{ $t->Nama_Tujuan }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- budget --}}
        <div class="mb-5">
            <label for="budget" class="text-sm font-bold block mb-2">Budget per orang</label>
            <select name="budget" id="budget" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                <option value="">Tanpa batas</option>
                @foreach ($budgetList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($f['budget'] === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1.5">Dihitung dari perkiraan rata-rata pengeluaran per orang, bukan harga menu termahal.</p>
        </div>

        {{-- fasilitas --}}
        <details open class="group">
            <summary class="{{ $judul }}">
                <span>Fasilitas @if(count($f['fasilitas'])) <span class="ml-1 text-xs bg-teal-800 text-white rounded-full px-2 py-0.5">{{ count($f['fasilitas']) }}</span> @endif</span>
                <i class="fas fa-chevron-down text-xs text-gray-400 transition group-open:rotate-180"></i>
            </summary>
            <div class="mt-3 space-y-4">
                @foreach ($fasilitasGrup as $kelompok => $daftar)
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400 mb-1.5">{{ $kelompok }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($daftar as $fs)
                                <label>
                                    <input type="checkbox" name="fasilitas[]" value="{{ $fs->Id_Fasilitas }}" class="peer sr-only" @checked(in_array($fs->Id_Fasilitas, $f['fasilitas']))>
                                    <span class="{{ $chip }}"><i class="fas {{ $fs->Ikon ?: 'fa-check' }} text-xs"></i>{{ $fs->Nama_Fasilitas }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <label class="flex items-start gap-2 text-sm text-gray-600 cursor-pointer">
                    <input type="checkbox" name="fasilitas_wajib" value="1" class="mt-1 accent-teal-800" @checked($f['fasilitas_wajib'])>
                    <span>Hanya kafe yang punya <b>semua</b> fasilitas terpilih</span>
                </label>
            </div>
        </details>
    </section>

    <hr class="border-gray-200">

    {{-- ================= FILTER ================= --}}
    <section class="space-y-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-teal-800">
            <i class="fas fa-filter mr-1"></i> Filter
        </h3>

        {{-- lokasi --}}
        <div>
            <p class="text-sm font-bold mb-2">Jarak dari saya</p>
            <button type="button" id="btnLokasi"
                    class="w-full flex items-center justify-center gap-2 border rounded-lg px-3 py-2 text-sm font-medium transition
                           {{ $f['lat'] !== null ? 'border-emerald-600 text-emerald-700 bg-emerald-50' : 'border-gray-300 text-gray-700 hover:border-teal-800' }}">
                <i class="fas fa-location-crosshairs"></i>
                <span id="lblLokasi">{{ $f['lat'] !== null ? 'Lokasi aktif' : 'Gunakan lokasi saya' }}</span>
            </button>
            <p id="infoLokasi" class="text-xs text-gray-500 mt-1.5 {{ $f['lat'] !== null ? 'hidden' : '' }}">Aktifkan lokasi untuk melihat jarak dan memakai filter jarak.</p>
            <button type="button" id="btnHapusLokasi" class="text-xs text-red-600 mt-1.5 hover:underline {{ $f['lat'] === null ? 'hidden' : '' }}">Matikan lokasi</button>

            <select name="jarak_km" id="jarakKm"
                    class="mt-3 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none disabled:bg-gray-100 disabled:text-gray-400"
                    @disabled($f['lat'] === null)>
                <option value="">Semua jarak</option>
                @foreach ($jarakList as $km => $label)
                    <option value="{{ $km }}" @selected($f['jarak_km'] !== null && (float) $f['jarak_km'] === (float) $km)>Dalam {{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- wilayah --}}
        @if ($kecamatanList->isNotEmpty())
        <details open class="group">
            <summary class="{{ $judul }}">
                <span>Wilayah</span>
                <i class="fas fa-chevron-down text-xs text-gray-400 transition group-open:rotate-180"></i>
            </summary>
            <div class="mt-2 space-y-1.5">
                @foreach ($kecamatanList as $kc)
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="kecamatan[]" value="{{ $kc }}" class="accent-teal-800 w-4 h-4" @checked(in_array($kc, $f['kecamatan']))>
                        {{ $kc }}
                    </label>
                @endforeach
            </div>
        </details>
        @endif

        {{-- kategori --}}
        <details open class="group">
            <summary class="{{ $judul }}">
                <span>Jenis kafe</span>
                <i class="fas fa-chevron-down text-xs text-gray-400 transition group-open:rotate-180"></i>
            </summary>
            <div class="mt-2 space-y-1.5">
                @foreach ($kategoriList as $kt)
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="kategori[]" value="{{ $kt->Id_Kategori_Kafe }}" class="accent-teal-800 w-4 h-4" @checked(in_array($kt->Id_Kategori_Kafe, $f['kategori']))>
                        <i class="fas {{ $kt->Ikon ?: 'fa-mug-hot' }} w-4 text-center text-teal-800 text-xs"></i>{{ $kt->Nama_Kategori }}
                    </label>
                @endforeach
            </div>
        </details>

        {{-- rating --}}
        <div>
            <p class="text-sm font-bold mb-2">Rating minimum</p>
            <div class="flex flex-wrap gap-2">
                @foreach ([null => 'Semua', 3.5 => '3,5+', 4 => '4,0+', 4.5 => '4,5+'] as $nilai => $label)
                    <label>
                        <input type="radio" name="rating_min" value="{{ $nilai }}" class="peer sr-only" @checked((float) ($f['rating_min'] ?? 0) === (float) ($nilai ?? 0))>
                        <span class="{{ $chip }}">@if($nilai)<i class="fas fa-star text-yellow-400 text-xs"></i>@endif{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- jam & meja --}}
        <div class="space-y-3">
            @foreach ([['buka_sekarang', 'Buka sekarang', 'fa-clock'], ['meja_tersedia', 'Meja masih tersedia', 'fa-chair']] as [$nm, $lb, $ic])
                <label class="flex items-center justify-between cursor-pointer text-sm text-gray-700">
                    <span><i class="fas {{ $ic }} w-5 text-teal-800"></i>{{ $lb }}</span>
                    <span class="relative inline-block">
                        <input type="checkbox" name="{{ $nm }}" value="1" class="peer sr-only" @checked($f[$nm])>
                        <span class="block w-11 h-6 rounded-full bg-gray-300 peer-checked:bg-emerald-600 transition peer-focus-visible:ring-2 peer-focus-visible:ring-yellow-400"></span>
                        <span class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>
            @endforeach
        </div>
    </section>

    <div class="flex gap-2 pt-2">
        <button type="submit" class="flex-1 bg-gray-800 text-white py-2.5 rounded-lg font-medium hover:bg-gray-700 transition">Terapkan</button>
        <a href="{{ route('kafe.index') }}" id="btnReset" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-700 font-medium hover:border-red-500 hover:text-red-600 transition">Reset</a>
    </div>
</form>
