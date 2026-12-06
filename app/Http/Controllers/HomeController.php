<?php

namespace App\Http\Controllers;

use App\Models\Kafe;
use App\Models\KategoriKafe;
use App\Models\TujuanKunjungan;

class HomeController extends Controller
{
    public function index()
    {
        $unggulan = Kafe::aktif()->with(['kategori', 'jam'])->withCount('slots')
            ->orderByDesc('Rating_Kafe')->limit(3)->get();

        return view('home.index', [
            'unggulan'  => $unggulan,
            'tujuan'    => TujuanKunjungan::orderBy('Id_Tujuan')->get(),
            'kategori'  => KategoriKafe::orderBy('Id_Kategori_Kafe')->get(),
            'totalKafe' => Kafe::aktif()->count(),
            'kecamatan' => Kafe::aktif()->whereNotNull('Kecamatan')->distinct()->count('Kecamatan'),
        ]);
    }
}
