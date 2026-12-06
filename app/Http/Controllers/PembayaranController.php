<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    public function show(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);
        $this->service->prosesOtomatis();
        $reservasi->refresh();

        if (! $reservasi->bolehBayar()) {
            return redirect()->route('reservasi.show', $reservasi)->withErrors(['aksi' => 'Tagihan DP sudah tidak tersedia.']);
        }

        $reservasi->load(['kafe', 'slot', 'pembayaran', 'items.menu']);
        return view('pembayaran.show', ['reservasi' => $reservasi, 'metode' => ReservasiService::METODE]);
    }

    public function bayar(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'metode'   => ['required', Rule::in(array_keys(ReservasiService::METODE))],
            'penyedia' => ['nullable', 'string'],
            'setuju'   => ['accepted'],
        ], [
            'setuju.accepted' => 'Centang persetujuan ketentuan pembayaran DP terlebih dahulu.',
        ]);

        // E-Wallet & Transfer Bank wajib memilih penyedia yang tersedia
        $pilihan = ReservasiService::METODE[$data['metode']];
        if ($pilihan && ! in_array($data['penyedia'] ?? null, $pilihan, true)) {
            return back()->withErrors(['penyedia' => 'Pilih ' . ($data['metode'] === 'E-Wallet' ? 'e-wallet' : 'bank') . ' yang digunakan.'])->withInput();
        }
        $metode = trim($data['metode'] . ' ' . ($pilihan ? $data['penyedia'] : ''));

        if (! $this->service->bayar($reservasi, $metode)) {
            return redirect()->route('reservasi.show', $reservasi)->withErrors(['aksi' => 'Waktu bayar habis. Reservasi dibatalkan.']);
        }
        return redirect()->route('reservasi.show', $reservasi)->with('ok', 'DP berhasil dibayar. Reservasi terkonfirmasi.');
    }
}
