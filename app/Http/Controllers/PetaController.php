<?php

namespace App\Http\Controllers;

use App\Services\PencarianKafe;
use Illuminate\Http\Request;

class PetaController extends Controller
{
    public function __construct(private PencarianKafe $pencarian)
    {
    }

    public function index(Request $request)
    {
        $f = $this->pencarian->bersihkan($request->query());
        $hasil = $this->pencarian->cari($f);

        $titik = $hasil->filter(fn ($k) => $k->koordinat)->map(fn ($k) => [
            'id'        => $k->Id_Kafe,
            'nama'      => $k->Nama_Kafe,
            'alamat'    => $k->Lokasi_Kafe,
            'kategori'  => $k->kategori->Nama_Kategori ?? null,
            'foto'      => $k->foto_url,
            'rating'    => $k->Rating_Kafe,
            'harga'     => $k->kisaran_harga,
            'buka'      => $k->status['buka'],
            'statusTeks' => $k->status['teks'],
            'lat'       => $k->koordinat[0],
            'lng'       => $k->koordinat[1],
            'url'       => route('kafe.show', $k->Id_Kafe),
        ])->values();

        return view('peta.index', [
            'f'      => $f,
            'titik'  => $titik,
            'pusat'  => config('teno.pusat_kota'),
            'jarakList' => PencarianKafe::JARAK,
        ]);
    }
}
