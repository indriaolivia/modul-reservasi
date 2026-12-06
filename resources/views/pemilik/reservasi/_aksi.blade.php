{{-- Tombol aksi pemilik: verifikasi (menunggu) / kehadiran (hari H). Variabel: $r (dengan $r->meja_cukup, $r->label_rencana) --}}
@if($r->status === 'menunggu')
    @if($r->meja_cukup)
        <form method="POST" action="{{ route('pemilik.reservasi.setujui', $r) }}" class="m-0">@csrf
            <button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold px-4 py-2 shadow-sm shadow-teal-700/20 transition" title="Meja: {{ $r->label_rencana }}">
                <i class="fas fa-check text-xs"></i>Setujui
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('pemilik.reservasi.waitinglist', $r) }}" class="m-0">@csrf
            <button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-amber-950 text-sm font-semibold px-4 py-2 transition" title="Tidak ada meja tersisa yang cocok untuk {{ $r->jumlah_orang }} orang">
                <i class="fas fa-list-ol text-xs"></i>Waiting List
            </button>
        </form>
    @endif
    <button type="button" data-bs-toggle="modal" data-bs-target="#modalTolak"
            data-action="{{ route('pemilik.reservasi.tolak', $r) }}" data-nama="{{ $r->user->name }}"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl ring-1 ring-red-200 text-red-600 hover:bg-red-50 text-sm font-semibold px-4 py-2 transition">
        <i class="fas fa-xmark text-xs"></i>Tolak
    </button>
@elseif($r->bolehDitandaiKehadiran())
    <form method="POST" action="{{ route('pemilik.reservasi.kehadiran', $r) }}" class="m-0">@csrf
        <input type="hidden" name="hadir" value="1">
        <button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold px-4 py-2 shadow-sm shadow-teal-700/20 transition">
            <i class="fas fa-user-check text-xs"></i>Hadir
        </button>
    </form>
    <form method="POST" action="{{ route('pemilik.reservasi.kehadiran', $r) }}" class="m-0"
          onsubmit="return confirm('Tandai {{ addslashes($r->user->name) }} tidak datang? DP tidak dikembalikan.')">@csrf
        <input type="hidden" name="hadir" value="0">
        <button class="inline-flex items-center justify-center gap-1.5 rounded-xl ring-1 ring-orange-200 text-orange-700 hover:bg-orange-50 text-sm font-semibold px-4 py-2 transition">
            <i class="fas fa-user-slash text-xs"></i>Tidak datang
        </button>
    </form>
@endif
