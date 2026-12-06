<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kafe;
use App\Services\PencarianKafe;
use Illuminate\Http\Request;

class KafeApiController extends Controller
{
    public function __construct(private PencarianKafe $pencarian)
    {
    }

    /** GET /api/kafe : parameter sama dengan halaman pencarian. */
    public function index(Request $request)
    {
        $f = $this->pencarian->bersihkan($request->query());
        $hasil = $this->pencarian->cari($f);

        return response()->json([
            'success' => true,
            'total'   => $hasil->count(),
            'bobot'   => $this->pencarian->bobot($f['tujuan']),
            'data'    => $hasil->map(fn ($k) => [
                'Id_Kafe'    => $k->Id_Kafe,
                'Nama_Kafe'  => $k->Nama_Kafe,
                'Kategori'   => $k->kategori->Nama_Kategori ?? null,
                'Kecamatan'  => $k->Kecamatan,
                'Rating'     => $k->Rating_Kafe,
                'Kisaran_Harga' => $k->kisaran_harga,
                'Jarak_m'    => $k->jarak_m,
                'Buka'       => $k->status['buka'],
                'Skor'       => $k->skor,
                'Skor_Detail' => $k->skor_detail['nilai'],
                'Bobot_Efektif' => $k->skor_detail['bobot'],
            ])->values(),
        ]);
    }

    public function show($id)
    {
        $k = Kafe::aktif()->with(['kategori', 'fasilitas', 'tujuan', 'foto', 'jam', 'meja'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $k, 'status' => $k->statusBuka()]);
    }
}
