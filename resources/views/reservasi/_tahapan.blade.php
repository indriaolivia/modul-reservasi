{{-- Stepper tahapan reservasi. Variabel: $r (Reservasi) --}}
@php
    $tahap = match (true) {
        in_array($r->status, ['terkonfirmasi', 'selesai']) => 4,
        $r->status === 'disetujui'     => 2,
        in_array($r->status, ['menunggu', 'waiting_list']) => 1,
        default => 0,
    };
    $langkah = [
        ['fa-paper-plane',   'Dikirim'],
        ['fa-user-check',    'Diverifikasi'],
        ['fa-wallet',        'Bayar DP ' . \App\Services\ReservasiService::DP_PERSEN . '%'],
        ['fa-circle-check',  'Terkonfirmasi'],
    ];
@endphp

@if($tahap > 0)
<div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-200 p-5 mb-4">
    <h3 class="text-sm font-bold text-gray-800 mb-4">Tahapan Reservasi</h3>
    <ol class="flex items-start m-0 p-0 list-none">
        @foreach($langkah as $i => [$ikon, $teks])
            @php($selesai = $tahap > $i)
            @php($aktif = $tahap === $i)
            <li class="relative flex-1 flex flex-col items-center text-center">
                @if(! $loop->last)
                    <span class="absolute top-5 left-1/2 w-full h-0.5 {{ $tahap > $i + 1 ? 'bg-teal-600' : 'bg-gray-200' }}"></span>
                @endif
                <span class="relative z-10 w-10 h-10 rounded-full grid place-items-center text-sm
                    {{ $selesai ? 'bg-teal-700 text-white shadow-md shadow-teal-700/30' : ($aktif ? 'bg-white text-teal-700 ring-2 ring-teal-600' : 'bg-gray-100 text-gray-400') }}">
                    @if($aktif)<span class="absolute inset-0 rounded-full ring-4 ring-teal-200 animate-pulse"></span>@endif
                    <i class="fas {{ $selesai ? 'fa-check' : $ikon }}"></i>
                </span>
                <span class="mt-2 text-[11px] sm:text-xs leading-tight font-semibold {{ $selesai ? 'text-teal-800' : ($aktif ? 'text-gray-800' : 'text-gray-400') }}">{{ $teks }}</span>
            </li>
        @endforeach
    </ol>
</div>
@endif
