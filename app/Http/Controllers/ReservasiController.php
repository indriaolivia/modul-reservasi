<?php

namespace App\Http\Controllers;

use App\Models\Kafe;
use App\Models\PengembalianDana;
use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Http\Request;

class ReservasiController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    /** Kafe harus terverifikasi (sama dengan yang tampil di pencarian). */
    private function pastikanBisaReservasi(Kafe $kafe): void
    {
        abort_unless($kafe->Status_Validasi === 'Terverifikasi', 404);
    }

    public function create(Request $request, Kafe $kafe)
    {
        $this->pastikanBisaReservasi($kafe);
        $kafe->load(['kategori', 'jam', 'tipeMeja']);

        $tanggal = KafeController::tanggalReservasi($request->query('tanggal'));
        $slots = $kafe->slots()->orderBy('Jam_Mulai')->get()->each(function ($s) use ($tanggal) {
            $s->siapkanTampilan($tanggal);
            // Slot ditutup untuk reservasi baru mulai 60 menit sebelum dimulai
            $s->tutup = now()->gte($s->mulaiPada($tanggal)->subMinutes(\App\Services\ReservasiService::BATAS_VERIFIKASI_MENIT));
        });

        $menu = $kafe->menu()->with('kategori')
            ->orderBy('Id_Kategori')->orderByDesc('Menu_Andalan')->orderBy('Nama_Menu')->get();

        return view('reservasi.create', [
            'kafe'     => $kafe,
            'tanggal'  => $tanggal,
            'slots'    => $slots,
            'menuGrup' => $menu->groupBy(fn ($m) => $m->kategori->Nama_Kategori ?? ($m->Jenis_Menu ?: 'Lainnya')),
            'status'   => $kafe->statusBuka(),
            'maksRombongan' => $kafe->maksRombongan(),
        ]);
    }

    public function store(Request $request, Kafe $kafe)
    {
        $this->pastikanBisaReservasi($kafe);

        $data = $request->validate([
            'tanggal'       => ['required', 'date', 'after_or_equal:today'],
            'slot_waktu_id' => ['required', 'exists:slot_waktu,Id_Slot'],
            'jumlah_orang'  => ['required', 'integer', 'min:1', 'max:50'],
            'menu'          => ['array'],
            'menu.*'        => ['nullable', 'integer', 'min:0', 'max:50'],
        ], [
            'slot_waktu_id.required' => 'Pilih slot waktu terlebih dahulu.',
            'tanggal.after_or_equal' => 'Tanggal reservasi tidak boleh sebelum hari ini.',
        ]);

        $r = $this->service->buat($request->user(), $kafe->Id_Kafe, $data);

        return redirect()->route('reservasi.show', $r)->with('ok', 'Reservasi terkirim. Menunggu verifikasi kafe.');
    }

    public function index(Request $request)
    {
        $this->service->prosesOtomatis();

        $daftar = Reservasi::with(['kafe', 'slot', 'pembayaran.pengembalian', 'items.menu'])
            ->where('Id_User', $request->user()->id)->latest()->get();

        return view('reservasi.index', compact('daftar'));
    }

    /** Detail reservasi + struk DP. */
    public function show(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);
        $this->service->prosesOtomatis();
        $reservasi->refresh()->load(['user', 'kafe', 'slot', 'pembayaran.pengembalian', 'items.menu', 'waitingList']);

        return view('reservasi.show', ['r' => $reservasi]);
    }

    /** Validasi rekening / e-wallet tujuan pengembalian DP. */
    public static function aturanTujuanRefund(string $wajib = 'required'): array
    {
        $metode = array_keys(array_diff_key(ReservasiService::METODE, ['QRIS' => 1]));
        $penyedia = array_merge(...array_values(ReservasiService::METODE));

        return [
            'refund_metode'    => [$wajib, 'in:' . implode(',', $metode)],
            'refund_penyedia'  => [$wajib, 'in:' . implode(',', $penyedia)],
            'refund_nomor'     => [$wajib, 'regex:/^[0-9 \-]{6,30}$/'],
            'refund_atas_nama' => [$wajib, 'string', 'max:100'],
        ];
    }

    private const PESAN_REFUND = [
        'refund_metode.required'    => 'Pilih tujuan pengembalian DP (Transfer Bank / E-Wallet).',
        'refund_penyedia.required'  => 'Pilih bank / e-wallet tujuan pengembalian.',
        'refund_nomor.required'     => 'Isi nomor rekening / nomor e-wallet.',
        'refund_nomor.regex'        => 'Nomor rekening / e-wallet hanya boleh angka (6-30 digit).',
        'refund_atas_nama.required' => 'Isi nama pemilik rekening / e-wallet.',
    ];

    private function tujuanRefund(array $d): array
    {
        return [
            'metode'    => $d['refund_metode'],
            'penyedia'  => $d['refund_penyedia'],
            'nomor'     => $d['refund_nomor'],
            'atas_nama' => $d['refund_atas_nama'],
        ];
    }

    /** Halaman konfirmasi pembatalan: ringkasan reservasi, kebijakan DP/refund, alasan. */
    public function formBatal(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);
        $this->service->prosesOtomatis();
        $reservasi->refresh()->load(['kafe', 'slot', 'pembayaran']);

        if (! $reservasi->bolehDibatalkan()) {
            return redirect()->route('reservasi.show', $reservasi)->withErrors(['aksi' => in_array($reservasi->status, Reservasi::AKTIF)
                ? 'Pembatalan hanya bisa dilakukan maksimal H-1 sebelum tanggal reservasi.'
                : 'Reservasi ini sudah tidak dapat dibatalkan.']);
        }

        return view('reservasi.batal', ['r' => $reservasi]);
    }

    public function batalkan(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);
        $lunas = $reservasi->pembayaran?->status === 'lunas';

        $data = $request->validate(array_merge([
            'alasan'  => ['required', 'in:' . implode(',', PengembalianDana::ALASAN_PELANGGAN)],
            'catatan' => ['nullable', 'required_if:alasan,Lainnya', 'string', 'max:150'],
        ], $lunas ? self::aturanTujuanRefund() : []), array_merge([
            'alasan.required'     => 'Pilih alasan pembatalan.',
            'catatan.required_if' => 'Tuliskan alasan pembatalan.',
        ], self::PESAN_REFUND));

        if (! empty($data['refund_metode']) && ! in_array($data['refund_penyedia'], ReservasiService::METODE[$data['refund_metode']])) {
            return back()->withInput()->withErrors(['refund_penyedia' => 'Pilihan bank / e-wallet tidak sesuai.']);
        }

        $catatan = trim((string) ($data['catatan'] ?? ''));
        $alasan = $data['alasan'] === 'Lainnya' ? $catatan : $data['alasan'] . ($catatan ? ' (' . $catatan . ')' : '');

        $this->service->batalkan($reservasi, $alasan, $lunas ? $this->tujuanRefund($data) : null);

        return redirect()->route('reservasi.show', $reservasi)->with('ok', 'Reservasi dibatalkan. Alasan sudah dikirim ke pemilik kafe.'
            . ($lunas ? ' Pengembalian DP sedang diproses kafe.' : ''));
    }

    /** Pelanggan mengisi rekening / e-wallet tujuan pengembalian DP (setelah dibatalkan oleh kafe). */
    public function isiRefund(Request $request, Reservasi $reservasi)
    {
        abort_unless($reservasi->user_id === $request->user()->id, 403);
        $data = $request->validate(self::aturanTujuanRefund(), self::PESAN_REFUND);
        if (! in_array($data['refund_penyedia'], ReservasiService::METODE[$data['refund_metode']])) {
            return back()->withInput()->withErrors(['refund_penyedia' => 'Pilihan bank / e-wallet tidak sesuai.']);
        }

        $this->service->isiTujuanRefund($reservasi, $this->tujuanRefund($data));

        return back()->with('ok', 'Rekening tujuan tersimpan. Kafe akan segera mengembalikan DP.');
    }
}
