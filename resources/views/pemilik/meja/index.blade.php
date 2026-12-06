@extends('layouts.teno')
@section('content')
@php
    use App\Services\AlokasiMeja;
    use App\Models\SlotWaktu;
    $kelasInput = 'w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-2 text-sm focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition';
    $contohRombongan = [2, 4, 6, 8, 10, 12];
@endphp

<div class="max-w-5xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 m-0">Pengaturan Meja</h1>
        <p class="text-sm text-gray-500 mt-1 mb-0">Berlaku untuk semua slot.</p>
    </div>

    @forelse($daftarKafe as $kafe)
        @php
            $tipe = $kafe->tipeMeja;
            $aktif = $tipe->where('Jumlah', '>', 0);
            $penuh = SlotWaktu::untukAlokasi($tipe, true);
            $bagTambah = $errors->getBag('tambah' . $kafe->Id_Kafe);
        @endphp

        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 overflow-hidden mb-6">
            {{-- Ringkasan --}}
            <div class="px-5 py-4 bg-gradient-to-r from-teal-800 to-teal-700 text-white flex flex-wrap items-center gap-x-6 gap-y-2">
                <div class="mr-auto">
                    <div class="text-[11px] uppercase tracking-widest text-teal-100 font-semibold">Kafe</div>
                    <div class="text-lg font-bold">{{ $kafe->Nama_Kafe }}</div>
                </div>
                @foreach([
                    ['Total meja', $aktif->sum('Jumlah')],
                    ['Total kursi', $aktif->sum(fn ($t) => $t->Kapasitas * $t->Jumlah)],
                    ['Rombongan maks.', AlokasiMeja::maksOrang($penuh) . ' orang'],
                ] as [$l, $v])
                    <div>
                        <div class="text-[11px] uppercase tracking-wide text-teal-100">{{ $l }}</div>
                        <div class="text-lg font-extrabold">{{ $v }}</div>
                    </div>
                @endforeach
            </div>

            <div class="p-5">
                {{-- Daftar tipe meja --}}
                <div class="hidden sm:grid grid-cols-[1fr_6.5rem_6.5rem_8rem_auto] gap-2 px-1 mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-400">
                    <span>Nama tipe</span><span>Kapasitas</span><span>Jumlah</span><span>Gabung</span><span></span>
                </div>

                <div class="space-y-2">
                    @forelse($tipe as $t)
                        @php $bag = $errors->getBag('ubah' . $t->Id_Tipe_Meja); @endphp
                        <form method="POST" action="{{ route('pemilik.meja.update', $t->Id_Tipe_Meja) }}"
                              class="grid grid-cols-2 sm:grid-cols-[1fr_6.5rem_6.5rem_8rem_auto] gap-2 items-center rounded-xl ring-1 ring-gray-100 p-2 {{ $t->Jumlah < 1 ? 'opacity-60' : '' }}">
                            @csrf @method('PUT')
                            <input name="nama" value="{{ $t->Nama_Tipe }}" maxlength="50" required class="{{ $kelasInput }} col-span-2 sm:col-span-1" aria-label="Nama tipe">
                            <label class="relative">
                                <input type="number" name="kapasitas" value="{{ $t->Kapasitas }}" min="1" max="30" required class="{{ $kelasInput }} pr-12" aria-label="Kapasitas">
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">orang</span>
                            </label>
                            <label class="relative">
                                <input type="number" name="jumlah" value="{{ $t->Jumlah }}" min="0" max="200" required class="{{ $kelasInput }} pr-10" aria-label="Jumlah meja">
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">meja</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                                <input type="hidden" name="gabung" value="0">
                                <input type="checkbox" name="gabung" value="1" class="accent-teal-700 w-4 h-4" @checked($t->Bisa_Digabung)> Bisa digabung
                            </label>
                            <div class="flex gap-1 justify-end col-span-2 sm:col-span-1">
                                <button class="rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold px-3 py-2 transition"><i class="fas fa-floppy-disk mr-1"></i>Simpan</button>
                                @unless(isset($dipakai[$t->Id_Tipe_Meja]))
                                    <button type="submit" form="hapus{{ $t->Id_Tipe_Meja }}" class="rounded-lg ring-1 ring-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold px-3 py-2 transition"
                                            onclick="return confirm('Hapus tipe meja {{ $t->Nama_Tipe }}?')" title="Hapus"><i class="fas fa-trash"></i></button>
                                @else
                                    <span class="rounded-lg text-gray-300 text-xs px-3 py-2 cursor-help" title="Dipakai di riwayat reservasi"><i class="fas fa-lock"></i></span>
                                @endunless
                            </div>
                            @if($bag->any())
                                <div class="col-span-full text-xs text-red-600">{{ $bag->first() }}</div>
                            @endif
                        </form>
                        <form id="hapus{{ $t->Id_Tipe_Meja }}" method="POST" action="{{ route('pemilik.meja.destroy', $t->Id_Tipe_Meja) }}" class="hidden">@csrf @method('DELETE')</form>
                    @empty
                        <div class="rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-800 text-sm p-4">
                            <i class="fas fa-triangle-exclamation mr-1"></i>Belum ada meja.
                        </div>
                    @endforelse
                </div>

                {{-- Tambah tipe --}}
                <form method="POST" action="{{ route('pemilik.meja.store', $kafe->Id_Kafe) }}"
                      class="mt-4 grid grid-cols-2 sm:grid-cols-[1fr_6.5rem_6.5rem_8rem_auto] gap-2 items-center rounded-xl border-2 border-dashed border-gray-200 p-2">
                    @csrf
                    <input name="nama" value="{{ $bagTambah->any() ? old('nama') : '' }}" maxlength="50" required placeholder="Mis. Meja besar / Sofa" class="{{ $kelasInput }} col-span-2 sm:col-span-1" aria-label="Nama tipe baru">
                    <label class="relative">
                        <input type="number" name="kapasitas" value="{{ $bagTambah->any() ? old('kapasitas') : '' }}" min="1" max="30" required placeholder="8" class="{{ $kelasInput }} pr-12" aria-label="Kapasitas">
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">orang</span>
                    </label>
                    <label class="relative">
                        <input type="number" name="jumlah" value="{{ $bagTambah->any() ? old('jumlah') : '' }}" min="0" max="200" required placeholder="2" class="{{ $kelasInput }} pr-10" aria-label="Jumlah meja">
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">meja</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                        <input type="hidden" name="gabung" value="0">
                        <input type="checkbox" name="gabung" value="1" class="accent-teal-700 w-4 h-4" checked> Bisa digabung
                    </label>
                    <div class="flex justify-end col-span-2 sm:col-span-1">
                        <button class="rounded-lg bg-gray-900 hover:bg-teal-800 text-white text-xs font-semibold px-3 py-2 transition"><i class="fas fa-plus mr-1"></i>Tambah</button>
                    </div>
                    @if($bagTambah->any())
                        <div class="col-span-full text-xs text-red-600">{{ $bagTambah->first() }}</div>
                    @endif
                </form>

                {{-- Simulasi pembagian meja --}}
                @if($aktif->isNotEmpty())
                    <div class="mt-5 rounded-xl bg-gray-50 ring-1 ring-gray-100 p-4">
                        <div class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-2">Simulasi</div>
                        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-1.5 text-sm">
                            @foreach($contohRombongan as $o)
                                @php $rc = AlokasiMeja::rencanakan($penuh, $o); @endphp
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500">{{ $o }} orang</span>
                                    <span class="font-semibold text-right {{ $rc ? 'text-gray-800' : 'text-red-600' }}">{{ $rc ? AlokasiMeja::label($rc['meja'], $tipe) : 'Tidak muat' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @empty
        <div class="bg-white rounded-2xl ring-1 ring-gray-200 px-6 py-16 text-center text-sm text-gray-500">Anda belum memiliki kafe terdaftar.</div>
    @endforelse

</div>
@endsection
