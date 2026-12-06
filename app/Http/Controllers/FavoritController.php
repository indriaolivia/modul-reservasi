<?php

namespace App\Http\Controllers;

use App\Models\Favorit;
use App\Models\Kafe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoritController extends Controller
{
    public function index()
    {
        $kafe = Favorit::with(['kafe' => fn ($q) => $q->withCount('slots'), 'kafe.kategori', 'kafe.jam'])
            ->where('Id_User', Auth::id())
            ->orderByDesc('Id_Favorit')
            ->get()
            ->pluck('kafe')
            ->filter(fn ($k) => $k && $k->Status_Validasi === 'Terverifikasi' && ! $k->deleted_at);

        foreach ($kafe as $k) {
            $k->status = $k->statusBuka();
        }

        return view('favorit.index', ['kafe' => $kafe->values(), 'favoritIds' => $kafe->pluck('Id_Kafe')->all()]);
    }

    /** Tambah atau hapus favorit. Mendukung permintaan biasa dan fetch (JSON). */
    public function toggle(Request $request)
    {
        $data = $request->validate(['Id_Kafe' => 'required|integer']);
        $kafe = Kafe::aktif()->findOrFail($data['Id_Kafe']);
        $idUser = Auth::id();

        $ada = Favorit::where('Id_User', $idUser)->where('Id_Kafe', $kafe->Id_Kafe)->first();
        if ($ada) {
            $ada->delete();
            $favorit = false;
        } else {
            Favorit::create([
                'Id_User' => $idUser,
                'Id_Kafe' => $kafe->Id_Kafe,
                'Tanggal' => now()->toDateString(),
                'Waktu'   => now()->format('H:i:s'),
            ]);
            $favorit = true;
        }

        if ($request->expectsJson()) {
            return response()->json(['favorit' => $favorit, 'pesan' => $favorit ? 'Disimpan ke favorit' : 'Dihapus dari favorit']);
        }

        return back()->with('success', $favorit ? 'Kafe disimpan ke favorit' : 'Kafe dihapus dari favorit');
    }

    public function destroy($id)
    {
        Favorit::where('Id_Favorit', $id)->where('Id_User', Auth::id())->delete();
        return back()->with('success', 'Kafe dihapus dari favorit');
    }
}
