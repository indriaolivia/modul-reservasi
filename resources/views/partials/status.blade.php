{{-- Lencana status reservasi / waiting list. Variabel: $status --}}
@php
    [$warna, $ikon] = [
        'menunggu'      => ['bg-gray-100 text-gray-700', 'fa-hourglass-half'],
        'waiting_list'  => ['bg-sky-50 text-sky-700', 'fa-list-ol'],
        'giliran'       => ['bg-yellow-100 text-yellow-800', 'fa-bell'],
        'disetujui'     => ['bg-yellow-100 text-yellow-800', 'fa-wallet'],
        'terkonfirmasi' => ['bg-emerald-50 text-emerald-700', 'fa-circle-check'],
        'selesai'       => ['bg-teal-50 text-teal-700', 'fa-user-check'],
        'tidak_datang'  => ['bg-orange-50 text-orange-700', 'fa-user-slash'],
        'ditolak'       => ['bg-red-50 text-red-600', 'fa-circle-xmark'],
        'dibatalkan'    => ['bg-red-50 text-red-600', 'fa-ban'],
        'keluar'        => ['bg-red-50 text-red-600', 'fa-right-from-bracket'],
    ][$status] ?? ['bg-gray-100 text-gray-700', 'fa-circle-info'];
    $label = [
        'terkonfirmasi' => 'DP lunas', 'waiting_list' => 'Waiting list', 'menunggu' => 'Menunggu verifikasi',
        'disetujui' => 'Menunggu DP', 'giliran' => 'Giliran', 'selesai' => 'Hadir', 'tidak_datang' => 'Tidak datang',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
@endphp
<span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full whitespace-nowrap {{ $warna }}">
    <i class="fas {{ $ikon }} text-[10px]"></i>{{ $label }}
</span>
