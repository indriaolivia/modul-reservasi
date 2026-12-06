<?php

namespace App\Http\Controllers;

use App\Models\WaitingList;
use App\Services\ReservasiService;
use Illuminate\Http\Request;

class WaitingListController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    public function index(Request $request)
    {
        $this->service->prosesOtomatis();

        $daftar = WaitingList::with(['reservasi.kafe', 'slot'])
            ->whereHas('reservasi', fn ($q) => $q
                ->where('Id_User', $request->user()->id)
                ->whereIn('Status', ['waiting_list', 'menunggu', 'disetujui']))
            ->whereIn('Status', ['menunggu', 'giliran', 'disetujui'])
            ->orderBy('Masuk_Pada')->get();

        return view('waitinglist.index', ['daftar' => $daftar]);
    }

    public function keluar(Request $request, WaitingList $waitingList)
    {
        abort_unless($waitingList->reservasi->user_id === $request->user()->id, 403);
        $this->service->batalkan($waitingList->reservasi, 'Keluar dari waiting list');

        return back()->with('ok', 'Kamu sudah keluar dari waiting list.');
    }
}