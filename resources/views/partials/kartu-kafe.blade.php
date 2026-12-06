{{-- Kartu kafe. Variabel: $k (model Kafe, sebaiknya dengan withCount('slots')), $favoritIds, opsional $tampilSkor, $hapusKartu --}}
@php
    $sudahFavorit = in_array($k->Id_Kafe, $favoritIds ?? []);
    $status = $k->status ?? $k->statusBuka();
    $jarak = $k->jarak_m ?? null;
    $url = route('kafe.show', array_filter(['id' => $k->Id_Kafe, 'lat' => request('lat'), 'lng' => request('lng')]));
    // tombol reservasi: kafe punya slot waktu dan pengguna bukan pemilik kafe
    $bisaReservasi = ($k->slots_count ?? 0) > 0 && ! auth()->user()?->isPemilik();
@endphp
<article data-kartu class="group bg-white rounded-xl shadow-md hover:shadow-xl transition-shadow overflow-hidden flex flex-col">
    <div class="relative">
        <a href="{{ $url }}" class="block overflow-hidden">
            <img src="{{ $k->foto_url }}" alt="{{ $k->Nama_Kafe }}" loading="lazy"
                 class="w-full h-56 object-cover transition-transform duration-500 group-hover:scale-105"
                 onerror="this.onerror=null;this.src='{{ asset('images/kafe-default.svg') }}'">
        </a>

        {{-- lencana atas kiri --}}
        <div class="absolute top-3 left-3 flex flex-col gap-1.5 items-start">
            @if (! empty($tampilSkor) && isset($k->skor))
                @php
                    $persen = (int) round($k->skor * 100);
                    // merah < 40, kuning 40-59, hijau muda 60-79, hijau tua >= 80
                    [$warnaSkor, $labelSkor] = match (true) {
                        $persen >= 80 => ['bg-emerald-600 text-white', 'Sangat cocok'],
                        $persen >= 60 => ['bg-lime-500 text-white', 'Cocok'],
                        $persen >= 40 => ['bg-yellow-400 text-gray-900', 'Lumayan'],
                        default       => ['bg-red-500 text-white', 'Kurang cocok'],
                    };
                @endphp
                <span class="{{ $warnaSkor }} text-xs font-bold px-2.5 py-1 rounded-full shadow"
                      title="Skor Weighted Scoring: {{ $labelSkor }}">
                    <i class="fas fa-bullseye mr-1"></i>{{ $persen }}% {{ strtolower($labelSkor) }}
                </span>
            @endif
            @if ($status['buka'] !== null)
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full shadow {{ $status['buka'] ? 'bg-white text-emerald-700' : 'bg-white text-red-600' }}">
                    <span class="inline-block w-1.5 h-1.5 rounded-full mr-1 align-middle {{ $status['buka'] ? 'bg-emerald-500' : 'bg-red-500' }}"></span>{{ $status['buka'] ? 'Buka' : 'Tutup' }}
                </span>
            @endif
        </div>

        {{-- favorit --}}
        <button type="button" data-fav="{{ $k->Id_Kafe }}" @if(! empty($hapusKartu)) data-hapus-kartu @endif
                aria-pressed="{{ $sudahFavorit ? 'true' : 'false' }}"
                class="absolute top-3 right-3 w-10 h-10 grid place-items-center bg-white rounded-full shadow text-lg transition
                       {{ $sudahFavorit ? 'text-red-500' : 'text-gray-400' }} hover:text-red-500"
                title="Simpan ke favorit">
            <i class="fas fa-heart"></i>
        </button>
    </div>

    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-start justify-between gap-3">
            <h3 class="text-lg font-semibold leading-snug">
                <a href="{{ $url }}" class="hover:text-teal-800">{{ $k->Nama_Kafe }}</a>
            </h3>
            <span class="shrink-0 flex items-center gap-1 text-sm font-bold text-green-600">
                <i class="fas fa-star text-yellow-400 text-xs"></i>{{ $k->Rating_Kafe ? number_format($k->Rating_Kafe, 1) : '-' }}
            </span>
        </div>

        <p class="mt-1 text-xs text-gray-500 flex flex-wrap items-center gap-x-2">
            @if ($k->kategori) <span class="font-medium text-teal-800">{{ $k->kategori->Nama_Kategori }}</span> @endif
            @if ($k->Kecamatan) <span><i class="fas fa-location-dot mr-1"></i>{{ $k->Kecamatan }}</span> @endif
            @if ($jarak !== null) <span><i class="fas fa-route mr-1"></i>{{ \App\Services\PencarianKafe::labelJarak($jarak) }}</span> @endif
        </p>

        <p class="mt-3 text-sm text-gray-600 line-clamp-2">{{ $k->Deskripsi_Kafe }}</p>

        {{-- fasilitas unggulan --}}
        @if ($k->relationLoaded('fasilitas') && $k->fasilitas->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($k->fasilitas as $fs)
                    <span @if ($loop->index >= 4) data-fas-lebih hidden @endif class="text-[11px] bg-gray-100 text-gray-600 px-2 py-1 rounded-md">
                        <i class="fas {{ $fs->Ikon ?: 'fa-check' }} mr-1 text-teal-800"></i>{{ $fs->Nama_Fasilitas }}
                    </span>
                @endforeach
                @if ($k->fasilitas->count() > 4)
                    <button type="button" data-fas-toggle aria-expanded="false"
                            data-teks-tutup="Sembunyikan" data-teks-buka="+{{ $k->fasilitas->count() - 4 }}"
                            onclick="const w=this.parentElement,o=this.getAttribute('aria-expanded')!=='true';w.querySelectorAll('[data-fas-lebih]').forEach(e=>e.hidden=!o);this.setAttribute('aria-expanded',o);this.textContent=o?this.dataset.teksTutup:this.dataset.teksBuka"
                            class="text-[11px] font-semibold text-teal-800 hover:underline px-1 py-1 cursor-pointer">+{{ $k->fasilitas->count() - 4 }}</button>
                @endif
            </div>
        @endif

        <div class="mt-auto pt-4 flex items-center justify-between text-sm">
            <span class="font-semibold text-gray-700 whitespace-nowrap">{{ $k->kisaran_harga ?? 'Harga belum tersedia' }}</span>
            <span class="text-xs text-right {{ $status['buka'] ? 'text-emerald-700' : 'text-gray-500' }}">{{ $status['teks'] }}</span>
        </div>

        @if ($bisaReservasi)
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="{{ $url }}"
                   class="text-center border border-gray-800 text-gray-800 py-2.5 rounded-lg font-medium hover:bg-gray-800 hover:text-white transition">
                    Detail
                </a>
                <a href="{{ route('reservasi.create', $k->Id_Kafe) }}"
                   class="text-center bg-gray-800 text-white py-2.5 rounded-lg font-medium hover:bg-gray-700 transition">
                    <i class="fas fa-calendar-check mr-1"></i>Reservasi
                </a>
            </div>
        @else
            <a href="{{ $url }}"
               class="mt-4 block text-center bg-gray-800 text-white py-2.5 rounded-lg font-medium hover:bg-gray-700 transition">
                Lihat Selengkapnya
            </a>
        @endif
    </div>
</article>
