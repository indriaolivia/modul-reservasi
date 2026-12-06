<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kafe;
use App\Models\Reservasi;
use App\Models\SlotWaktu;
use App\Services\AlokasiMeja;
use App\Models\WaitingList;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReservasiMasukController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    private function pastikanMilik(Reservasi $r): void
    {
        abort_unless(
            Kafe::withTrashed()->where('Id_Kafe', $r->kafe_id)
                ->where('Id_Pemilik_Kafe', Auth::id())
                ->exists(),
            403
        );
    }

    /**
     * Untuk reservasi "menunggu": ketersediaan meja slot & rencana meja rombongan
     * (dipakai untuk menentukan tombol Setujui / Waiting list).
     */
    private function hitungSisa(Reservasi $r): void
    {
        if ($r->status === 'menunggu') {
            $r->tipe_meja = $r->slot->ketersediaan($r->tanggal->toDateString());
            $r->sisa_meja = (int) $r->tipe_meja->sum('sisa');
            $r->rencana_meja = AlokasiMeja::rencanakan(SlotWaktu::untukAlokasi($r->tipe_meja), (int) $r->jumlah_orang);
            $r->label_rencana = $r->rencana_meja ? AlokasiMeja::label($r->rencana_meja['meja'], $r->tipe_meja) : null;
            $r->meja_cukup = (bool) $r->rencana_meja;
        }
    }

    public function index()
    {
        $this->service->prosesOtomatis();

        $ids = Kafe::where('Id_Pemilik_Kafe', Auth::id())->pluck('Id_Kafe');

        // Reservasi dari waiting list dikelola di halaman Waiting List
        $daftar = Reservasi::with(['user', 'kafe', 'slot', 'pembayaran.pengembalian'])
            ->whereIn('Id_Kafe', $ids)
            ->whereNotIn('Status', ['waiting_list'])
            ->whereDoesntHave('waitingList', fn ($q) => $q->whereIn('Status', WaitingList::AKTIF))
            ->latest()
            ->get()
            ->each(fn ($r) => $this->hitungSisa($r));

        $stat = [
            'menunggu'     => $daftar->where('status', 'menunggu')->count(),
            'disetujui'    => $daftar->whereIn('status', ['disetujui', 'terkonfirmasi'])->count(),
            'waiting_list' => WaitingList::whereIn('Id_Kafe', $ids)->whereIn('Status', WaitingList::AKTIF)->count(),
            'ditolak'      => $daftar->where('status', 'ditolak')->count(),
        ];

        return view('pemilik.reservasi.index', compact('daftar', 'stat'));
    }

    /** Detail reservasi. */
    public function show(Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $this->service->prosesOtomatis();
        $reservasi->refresh()->load(['user', 'kafe', 'slot', 'pembayaran.pengembalian', 'items.menu', 'waitingList']);
        $this->hitungSisa($reservasi);

        return view('pemilik.reservasi.show', ['r' => $reservasi]);
    }

    public function setujui(Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $this->service->setujui($reservasi);

        return back()->with('ok', 'Reservasi disetujui.');
    }

    public function waitingList(Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $this->service->masukkanWaitingList($reservasi);

        return back()->with('ok', 'Pelanggan masuk waiting list.');
    }

    public function tolak(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:200']]);
        $this->service->tolak($reservasi, $data['alasan'] ?? null);

        return back()->with('ok', 'Reservasi ditolak.');
    }

    /** Pemilik membatalkan reservasi yang sudah disetujui / lunas, mis. kafe tutup mendadak. DP dikembalikan. */
    public function batalkan(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $data = $request->validate(['alasan' => ['required', 'string', 'max:200']], [
            'alasan.required' => 'Tuliskan alasan pembatalan untuk pelanggan.',
        ]);
        $this->service->batalkanOlehPemilik($reservasi, $data['alasan']);

        return back()->with('ok', 'Reservasi dibatalkan. Pelanggan sudah diberi tahu.');
    }

    /** Pemilik mengonfirmasi DP sudah ditransfer balik ke pelanggan. */
    public function selesaikanRefund(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:200']]);
        $this->service->selesaikanRefund($reservasi, $data['catatan'] ?? null);

        return back()->with('ok', 'Pengembalian DP dikonfirmasi. Pelanggan sudah diberi tahu.');
    }

    /** Tandai pelanggan hadir / tidak datang (mulai hari H). */
    public function kehadiran(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($reservasi);
        $hadir = $request->validate(['hadir' => ['required', 'boolean']])['hadir'];
        $this->service->tandaiKehadiran($reservasi, (bool) $hadir);

        return back()->with('ok', $hadir ? 'Ditandai hadir.' : 'Ditandai tidak datang.');
    }
}
