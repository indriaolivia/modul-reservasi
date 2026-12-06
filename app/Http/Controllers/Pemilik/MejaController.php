<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kafe;
use App\Models\ReservasiMeja;
use App\Models\TipeMeja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Pemilik mengatur tipe meja kafenya (berlaku untuk semua slot). */
class MejaController extends Controller
{
    private function kafeMilik(int $id): Kafe
    {
        return Kafe::where('Id_Pemilik_Kafe', Auth::id())->findOrFail($id);
    }

    private function tipeMilik(TipeMeja $tipe): TipeMeja
    {
        $this->kafeMilik($tipe->Id_Kafe);
        return $tipe;
    }

    private function aturan(): array
    {
        return [
            'nama'      => ['required', 'string', 'max:50'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:30'],
            'jumlah'    => ['required', 'integer', 'min:0', 'max:200'],
            'gabung'    => ['nullable', 'boolean'],
        ];
    }

    private const PESAN = [
        'nama.required'      => 'Isi nama tipe meja.',
        'kapasitas.required' => 'Isi kapasitas meja.',
        'kapasitas.max'      => 'Kapasitas maksimal 30 orang per meja.',
        'jumlah.required'    => 'Isi jumlah meja.',
    ];

    private function kolom(array $d): array
    {
        return [
            'Nama_Tipe'     => trim($d['nama']),
            'Kapasitas'     => $d['kapasitas'],
            'Jumlah'        => $d['jumlah'],
            'Bisa_Digabung' => (bool) ($d['gabung'] ?? false),
        ];
    }

    /** Samakan total meja di modul pencarian (ketersediaan_meja) dengan jumlah tipe meja. */
    private function sinkronKetersediaan(int $kafeId): void
    {
        $total = (int) TipeMeja::where('Id_Kafe', $kafeId)->sum('Jumlah');
        DB::table('ketersediaan_meja')->where('Id_Kafe', $kafeId)->update([
            'Total_Meja'      => $total,
            'Meja_Tersedia'   => DB::raw('LEAST(Meja_Tersedia, ' . $total . ')'),
            'Diperbarui_Pada' => now(),
        ]);
    }

    public function index()
    {
        $daftarKafe = Kafe::where('Id_Pemilik_Kafe', Auth::id())->with('tipeMeja')->orderBy('Nama_Kafe')->get();

        // Tipe meja yang pernah dipakai reservasi tidak bisa dihapus (riwayat), hanya dijadikan 0 meja
        $dipakai = ReservasiMeja::whereIn('Id_Tipe_Meja', $daftarKafe->flatMap->tipeMeja->pluck('Id_Tipe_Meja'))
            ->distinct()->pluck('Id_Tipe_Meja')->flip();

        return view('pemilik.meja.index', compact('daftarKafe', 'dipakai'));
    }

    public function store(Request $request, int $kafe)
    {
        $kafe = $this->kafeMilik($kafe);
        $d = $request->validateWithBag('tambah' . $kafe->Id_Kafe, $this->aturan(), self::PESAN);
        $kafe->tipeMeja()->create($this->kolom($d));
        $this->sinkronKetersediaan($kafe->Id_Kafe);

        return back()->with('ok', 'Tipe meja ditambahkan.');
    }

    public function update(Request $request, TipeMeja $tipe)
    {
        $this->tipeMilik($tipe);
        $d = $request->validateWithBag('ubah' . $tipe->Id_Tipe_Meja, $this->aturan(), self::PESAN);
        $tipe->update($this->kolom($d));
        $this->sinkronKetersediaan($tipe->Id_Kafe);

        return back()->with('ok', 'Tipe meja "' . $tipe->Nama_Tipe . '" disimpan.');
    }

    public function destroy(TipeMeja $tipe)
    {
        $this->tipeMilik($tipe);
        if (ReservasiMeja::where('Id_Tipe_Meja', $tipe->Id_Tipe_Meja)->exists()) {
            return back()->withErrors(['aksi' => 'Tipe meja ini tercatat di riwayat reservasi, jadi tidak bisa dihapus. Ubah jumlahnya menjadi 0 untuk berhenti memakainya.']);
        }
        $tipe->delete();
        $this->sinkronKetersediaan($tipe->Id_Kafe);

        return back()->with('ok', 'Tipe meja dihapus.');
    }
}
