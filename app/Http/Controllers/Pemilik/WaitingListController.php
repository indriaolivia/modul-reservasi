<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kafe;
use App\Models\WaitingList;
use App\Services\ReservasiService;
use Illuminate\Support\Facades\Auth;

class WaitingListController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    private function pastikanMilik(WaitingList $w): void
    {
        abort_unless(
            Kafe::where('Id_Kafe', $w->kafe_id)
                ->where('Id_Pemilik_Kafe', Auth::id())
                ->exists(),
            403
        );
    }

    public function index()
    {
        $this->service->prosesOtomatis();

        $ids = Kafe::where('Id_Pemilik_Kafe', Auth::id())->pluck('Id_Kafe');

        $antrean = WaitingList::with(['reservasi.user', 'reservasi.kafe', 'slot'])
            ->whereIn('Id_Kafe', $ids)
            ->whereIn('Status', WaitingList::AKTIF)
            ->orderBy('Tanggal')
            ->orderBy('Id_Slot')
            ->orderBy('Masuk_Pada')
            ->orderBy('Id_Waiting')
            ->get()
            ->groupBy(fn ($w) =>
                $w->tanggal->toDateString() . '|' . $w->slot_waktu_id
            );

        return view('pemilik.waitinglist.index', compact('antrean'));
    }

    public function validasi(WaitingList $waitingList)
    {
        $this->pastikanMilik($waitingList);

        $this->service->validasiWaiting($waitingList);

        return back()->with(
            'ok',
            'Antrean di-acc. Tagihan DP dikirim.'
        );
    }

    public function keluarkan(WaitingList $waitingList)
    {
        $this->pastikanMilik($waitingList);

        $this->service->keluarkanWaiting($waitingList);

        return back()->with('ok', 'Antrean dikeluarkan.');
    }
}






