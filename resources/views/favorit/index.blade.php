@extends('layouts.app')
@section('title', 'Kafe Favorit - TENO')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="text-center mb-10">
        <h1 class="text-3xl sm:text-4xl font-bold">Kafe Favorit Saya</h1>
        <p class="text-gray-500 mt-2"><span id="jumlahFav">{{ $kafe->count() }}</span> kafe tersimpan</p>
    </div>

    <div id="gridFav" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 {{ $kafe->isEmpty() ? 'hidden' : '' }}">
        @foreach ($kafe as $k)
            @include('partials.kartu-kafe', ['k' => $k, 'favoritIds' => $favoritIds, 'hapusKartu' => true])
        @endforeach
    </div>

    <div id="kosongFav" class="bg-white rounded-xl shadow-sm py-16 px-6 text-center {{ $kafe->isEmpty() ? '' : 'hidden' }}">
        <i class="fas fa-heart-crack text-5xl text-gray-300"></i>
        <h2 class="mt-4 text-xl font-semibold">Belum ada kafe favorit</h2>
        <p class="text-gray-500 mt-1">Tekan ikon hati pada kafe untuk menyimpannya di sini.</p>
        <a href="{{ route('kafe.index') }}" class="inline-block mt-5 bg-gray-800 text-white px-5 py-2.5 rounded-lg hover:bg-gray-700 transition">Cari kafe</a>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('favorit:berubah', () => {
    const n = document.querySelectorAll('#gridFav [data-kartu]').length;
    document.getElementById('jumlahFav').textContent = n;
    if (n === 0) { document.getElementById('gridFav').classList.add('hidden'); document.getElementById('kosongFav').classList.remove('hidden'); }
});
</script>
@endpush
