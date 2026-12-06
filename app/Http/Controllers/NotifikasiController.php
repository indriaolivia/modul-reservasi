<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $daftar = $user->notifications()->latest()->take(50)->get();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifikasi.index', compact('daftar'));
    }
}
