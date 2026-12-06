<?php

namespace App\Services;

use App\Models\MenuKafe;
use App\Models\Pembayaran;
use App\Models\PengembalianDana;
use App\Models\Reservasi;
use App\Models\SlotWaktu;
use App\Models\User;
use App\Models\WaitingList;
use App\Notifications\InfoReservasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur reservasi TENO:
 *  1. Pelanggan mengirim reservasi (tanggal, slot, jumlah orang, menu)      -> "menunggu"
 *     - Slot ditutup 60 menit sebelum dimulai.
 *     - Meja mengikuti tipe meja kafe (lihat AlokasiMeja): satu meja yang muat, atau gabungan maks. 3 meja
 *       yang boleh digabung. Rombongan yang tidak muat meski semua meja kosong ditolak.
 *     - Meja dialokasikan (tabel reservasi_meja) saat disetujui / saat antrean naik "giliran".
 *  2. Pemilik memverifikasi paling lambat 60 menit sebelum slot dimulai
 *     (jika tidak, reservasi otomatis dibatalkan):
 *       - Setujui      -> tagihan DP 30% (status "disetujui", batas bayar 20 menit)
 *       - Waiting list -> hanya jika meja tidak cukup, masuk antrean FIFO (status "waiting_list")
 *       - Tolak        -> status "ditolak" (+ alasan)
 *  3. Saat meja cukup untuk antrean terdepan (FIFO), antrean naik ke "giliran" dan meja ditahan.
 *     Pemilik meng-acc dalam 30 menit; jika tidak, sistem meng-acc otomatis -> tagihan DP 30%.
 *     Antrean hanya bisa di-acc saat berstatus "giliran" (meja sudah tersedia), jadi tidak ada overbooking.
 *     Antrean yang belum dapat meja hingga slot dimulai otomatis berakhir.
 *  4. Pelanggan membayar DP via QRIS / E-Wallet / Transfer Bank -> "terkonfirmasi",
 *     struk DP tercatat dan bisa dilihat pelanggan & pemilik di detail reservasi.
 *     Pengingat dikirim H-1 (24 jam) dan 2 jam sebelum slot dimulai.
 *  5. Pelanggan boleh membatalkan maksimal H-1 dengan alasan (diteruskan ke pemilik); pemilik boleh
 *     membatalkan sebelum slot dimulai (mis. kafe tutup mendadak) dengan alasan. Slot dilepas dan
 *     waiting list dimajukan (FIFO). DP yang lunas dikembalikan penuh lewat proses pengembalian:
 *     pelanggan mengisi rekening / e-wallet tujuan -> pemilik mentransfer & mengonfirmasi -> "dikembalikan".
 */
class ReservasiService
{
    public const DP_PERSEN = 30;
    public const BATAS_BAYAR_MENIT = 20;
    /** Batas pemilik meng-acc antrean berstatus "giliran" sebelum di-acc otomatis. */
    public const BATAS_GILIRAN_MENIT = 30;
    /** Reservasi harus dikirim & diverifikasi paling lambat sekian menit sebelum slot dimulai. */
    public const BATAS_VERIFIKASI_MENIT = 60;
    /** Pengingat sebelum slot dimulai (menit). */
    public const PENGINGAT_H1_MENIT = 24 * 60;
    public const PENGINGAT_DEKAT_MENIT = 2 * 60;

    /** Metode pembayaran DP beserta pilihan penyedianya. */
    public const METODE = [
        'QRIS'          => [],
        'E-Wallet'      => ['GoPay', 'OVO', 'DANA', 'ShopeePay'],
        'Transfer Bank' => ['BCA', 'BNI', 'BRI', 'Mandiri'],
    ];

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['aksi' => $pesan]);
    }

    private function kabari(?User $user, string $judul, string $pesan, ?string $url = null, ?string $kunci = null): void
    {
        $user?->notify(new InfoReservasi($judul, $pesan, $url, $kunci));
    }

    private function rp(int|float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    /** "Kopi X, 12/12/2026 pukul 10.00-12.00" */
    private function infoSlot(Reservasi $r): string
    {
        $r->loadMissing(['kafe', 'slot']);
        return $r->kafe->Nama_Kafe . ', ' . $r->tanggal->format('d/m/Y') . ' pukul ' . $r->slot->label;
    }

    private function urlPelanggan(Reservasi $r): string { return route('reservasi.show', $r); }
    private function urlPemilik(Reservasi $r): string   { return route('pemilik.reservasi.show', $r); }

    /** Pelanggan mengirim reservasi. Selalu menunggu verifikasi pemilik. */
    public function buat(User $user, int $kafeId, array $data): Reservasi
    {
        $reservasi = DB::transaction(function () use ($user, $kafeId, $data) {
            $slot = SlotWaktu::where('Id_Kafe', $kafeId)->findOrFail($data['slot_waktu_id']);

            if (now()->gte($slot->mulaiPada($data['tanggal'])->subMinutes(self::BATAS_VERIFIKASI_MENIT))) {
                $this->gagal('Reservasi slot ini sudah ditutup (paling lambat ' . self::BATAS_VERIFIKASI_MENIT . ' menit sebelum slot dimulai). Pilih slot lain.');
            }
            // Rombongan harus muat di meja kafe (saat semua meja kosong); jika muat tapi sedang penuh -> waiting list
            $tipe = $slot->ketersediaan($data['tanggal']);
            if ($tipe->sum('Jumlah') < 1) {
                $this->gagal('Kafe ini belum mengatur meja untuk reservasi.');
            }
            if (! AlokasiMeja::rencanakan(SlotWaktu::untukAlokasi($tipe, true), (int) $data['jumlah_orang'])) {
                $maks = AlokasiMeja::maksOrang(SlotWaktu::untukAlokasi($tipe, true));
                $this->gagal("Rombongan {$data['jumlah_orang']} orang terlalu besar untuk meja di kafe ini (maks. {$maks} orang per reservasi). Bagi menjadi beberapa reservasi atau hubungi kafe.");
            }

            $total = 0;
            $baris = [];
            foreach (($data['menu'] ?? []) as $menuId => $qty) {
                $qty = (int) $qty;
                if ($qty < 1) continue;
                $menu = MenuKafe::where('Id_Kafe', $kafeId)->findOrFail($menuId);
                $harga = (int) round($menu->Harga);
                $total += $harga * $qty;
                $baris[] = ['menu_kafe_id' => $menu->Id_Menu, 'qty' => $qty, 'harga' => $harga];
            }
            if ($total < 1) {
                $this->gagal('Pilih minimal satu menu pesanan.');
            }

            $ganda = Reservasi::where('Id_User', $user->id)
                ->where('Id_Slot', $slot->id)
                ->whereDate('Tanggal', $data['tanggal'])
                ->whereIn('Status', Reservasi::BERJALAN)
                ->lockForUpdate()
                ->exists();
            if ($ganda) {
                $this->gagal('Kamu sudah punya reservasi di slot ini.');
            }

            $reservasi = Reservasi::create([
                'user_id'       => $user->id,
                'kafe_id'       => $kafeId,
                'slot_waktu_id' => $slot->id,
                'tanggal'       => $data['tanggal'],
                'jumlah_orang'  => $data['jumlah_orang'],
                'total_pesanan' => $total,
                'dp'            => (int) round($total * self::DP_PERSEN / 100),
                'status'        => 'menunggu',
            ]);
            $reservasi->items()->createMany($baris);

            return $reservasi;
        }, 3);

        $this->kabari($reservasi->kafe->pemilik, 'Reservasi baru masuk',
            $user->name . ' · ' . $reservasi->jumlah_orang . ' orang · ' . $this->infoSlot($reservasi) . '.',
            $this->urlPemilik($reservasi));

        return $reservasi;
    }

    private function pastikanMenunggu(Reservasi $r): void
    {
        if ($r->status !== 'menunggu' || $r->waitingList()->exists()) {
            $this->gagal('Reservasi ini sudah diproses sebelumnya.');
        }
        if (now()->gte($r->mulaiPada()->subMinutes(self::BATAS_VERIFIKASI_MENIT))) {
            $this->gagal('Batas verifikasi sudah lewat (' . self::BATAS_VERIFIKASI_MENIT . ' menit sebelum slot dimulai).');
        }
    }

    /** Pemilik menyetujui reservasi -> tagihan DP 30%. Hanya jika meja masih cukup untuk rombongan. */
    public function setujui(Reservasi $r): void
    {
        DB::transaction(function () use ($r) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            $this->pastikanMenunggu($r);
            $slot = SlotWaktu::lockForUpdate()->findOrFail($r->slot_waktu_id);
            $rencana = $slot->rencanaMeja($r->tanggal->toDateString(), (int) $r->jumlah_orang);
            if (! $rencana) {
                $this->gagal("Tidak ada meja tersisa yang cocok untuk rombongan {$r->jumlah_orang} orang. Masukkan ke waiting list.");
            }
            $r->simpanMeja($rencana);
            $this->buatTagihanDp($r);
        }, 3);
    }

    /** Meja tidak cukup -> pemilik memasukkan reservasi ke waiting list (FIFO). */
    public function masukkanWaitingList(Reservasi $r): void
    {
        DB::transaction(function () use ($r) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            $this->pastikanMenunggu($r);
            $slot = SlotWaktu::lockForUpdate()->findOrFail($r->slot_waktu_id);
            if ($slot->rencanaMeja($r->tanggal->toDateString(), (int) $r->jumlah_orang)) {
                $this->gagal('Meja masih cukup, setujui saja.');
            }

            $r->update(['Status' => 'waiting_list']);
            $w = WaitingList::create([
                'reservasi_id'  => $r->id,
                'kafe_id'       => $r->kafe_id,
                'slot_waktu_id' => $r->slot_waktu_id,
                'tanggal'       => $r->tanggal,
                'status'        => 'menunggu',
                'masuk_at'      => now(),
            ]);

            $this->kabari($r->user, 'Masuk waiting list',
                'Antrean #' . $w->nomorUrut() . ' untuk ' . $this->infoSlot($r) . '. Kami kabari saat meja tersedia.',
                route('waitinglist.index'));
        }, 3);
    }

    /** Pemilik menolak reservasi. */
    public function tolak(Reservasi $r, ?string $alasan = null): void
    {
        DB::transaction(function () use ($r, $alasan) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            $this->pastikanMenunggu($r);

            $alasan = trim((string) $alasan);
            $r->update(['Status' => 'ditolak', 'alasan_batal' => $alasan ?: 'Ditolak oleh pemilik kafe']);

            $this->kabari($r->user, 'Reservasi ditolak',
                $this->infoSlot($r) . '.' . ($alasan ? ' Alasan: ' . rtrim($alasan, '.') . '.' : ''),
                $this->urlPelanggan($r));
        }, 3);
    }

    /** Disetujui -> buat tagihan DP 30%, pelanggan punya 20 menit untuk membayar. */
    private function buatTagihanDp(Reservasi $r): void
    {
        $r->update([
            'status'      => 'disetujui',
            'batas_bayar' => now()->addMinutes(self::BATAS_BAYAR_MENIT),
        ]);
        Pembayaran::updateOrCreate(
            ['Id_Reservasi' => $r->id],
            ['nominal' => $r->dp, 'status' => 'belum_bayar', 'metode' => null, 'dibayar_at' => null]
        );

        $this->kabari($r->user, 'Reservasi disetujui',
            'Bayar DP ' . $this->rp($r->dp) . ' sebelum pukul ' . $r->batas_bayar->format('H.i') . '.',
            route('pembayaran.show', $r));
    }

    /**
     * Pelanggan membatalkan / keluar dari waiting list. Reservasi yang sudah disetujui maksimal H-1.
     * Alasan wajib dan diteruskan ke pemilik kafe. Jika DP sudah lunas, $tujuanRefund
     * (rekening / e-wallet pelanggan) wajib diisi agar pemilik bisa mengembalikan DP.
     */
    public function batalkan(Reservasi $r, string $alasan, ?array $tujuanRefund = null): void
    {
        DB::transaction(function () use ($r, $alasan, $tujuanRefund) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            if (! $r->bolehDibatalkan()) {
                $this->gagal(in_array($r->status, Reservasi::AKTIF)
                    ? 'Pembatalan hanya bisa dilakukan maksimal H-1 sebelum tanggal reservasi.'
                    : 'Reservasi ini sudah tidak dapat dibatalkan.');
            }
            $alasan = rtrim(trim($alasan), '.');
            if ($alasan === '') {
                $this->gagal('Alasan pembatalan wajib diisi.');
            }
            if ($r->pembayaran?->status === 'lunas' && ! $tujuanRefund) {
                $this->gagal('Isi rekening / e-wallet tujuan pengembalian DP.');
            }

            $this->batalkanInternal($r, 'Dibatalkan pelanggan: ' . $alasan, 'batal', $tujuanRefund);
            $refund = $r->pembayaran?->pengembalian;

            $this->kabari($r->user, 'Reservasi dibatalkan',
                $this->infoSlot($r) . '.'
                . ($refund ? ' Pengembalian DP ' . $this->rp($refund->Nominal) . ' ke ' . $refund->tujuan() . ' sedang diproses kafe.' : ''),
                $this->urlPelanggan($r));

            $this->kabari($r->kafe->pemilik, 'Reservasi dibatalkan pelanggan',
                $r->user->name . ' · ' . $this->infoSlot($r) . '. Alasan: ' . $alasan . '.'
                . ($refund ? ' Kembalikan DP ' . $this->rp($refund->Nominal) . ' ke ' . $refund->tujuan() . ', lalu konfirmasi di detail reservasi.' : ''),
                $this->urlPemilik($r));
        }, 3);
    }

    /**
     * Lepas slot, lalu majukan waiting list. DP yang sudah lunas tidak langsung dianggap kembali:
     * dibuat data pengembalian (status pembayaran "proses_refund") yang harus ditransfer &
     * dikonfirmasi pemilik. Tanpa tujuan rekening, pelanggan diminta mengisinya dulu.
     */
    private function batalkanInternal(Reservasi $r, string $alasan, string $statusBelumBayar, ?array $tujuanRefund = null): void
    {
        $r->update(['Status' => 'dibatalkan', 'alasan_batal' => mb_strimwidth($alasan, 0, 255, '…'), 'batas_bayar' => null]);
        WaitingList::where('Id_Reservasi', $r->id)->whereIn('Status', WaitingList::AKTIF)->update(['Status' => 'keluar']);
        Pembayaran::where('Id_Reservasi', $r->id)->where('Status', 'belum_bayar')->update(['Status' => $statusBelumBayar]);

        $lunas = Pembayaran::where('Id_Reservasi', $r->id)->where('Status', 'lunas')->first();
        if ($lunas) {
            $lunas->update(['Status' => 'proses_refund']);
            PengembalianDana::create(array_merge([
                'Id_Pembayaran' => $lunas->Id_Pembayaran,
                'Nominal'       => $lunas->Nominal,
                'Status'        => 'menunggu_data',
                'Diminta_Pada'  => now(),
            ], $tujuanRefund ? $this->kolomTujuan($tujuanRefund) : []));
        }
        $r->load('pembayaran.pengembalian');

        $this->majukanAntrean($r->slot_waktu_id, $r->tanggal->toDateString());
    }

    /** ['metode','penyedia','nomor','atas_nama'] -> kolom tabel pengembalian_dana (status "diproses"). */
    private function kolomTujuan(array $t): array
    {
        return [
            'Metode_Tujuan' => $t['metode'] . ' - ' . $t['penyedia'],
            'Nomor_Tujuan'  => trim($t['nomor']),
            'Atas_Nama'     => trim($t['atas_nama']),
            'Status'        => 'diproses',
        ];
    }

    /** Pelanggan mengisi rekening / e-wallet tujuan pengembalian DP (mis. setelah dibatalkan oleh kafe). */
    public function isiTujuanRefund(Reservasi $r, array $tujuan): void
    {
        DB::transaction(function () use ($r, $tujuan) {
            $r = Reservasi::with('pembayaran')->lockForUpdate()->findOrFail($r->id);
            $refund = $r->pembayaran ? PengembalianDana::lockForUpdate()->where('Id_Pembayaran', $r->pembayaran->Id_Pembayaran)->first() : null;
            if (! $refund || $refund->Status !== 'menunggu_data') {
                $this->gagal('Data pengembalian DP sudah diisi sebelumnya.');
            }
            $refund->update($this->kolomTujuan($tujuan));

            $this->kabari($r->kafe->pemilik, 'Rekening pengembalian DP diisi',
                $r->user->name . ' · ' . $this->infoSlot($r) . '. Kembalikan DP ' . $this->rp($refund->Nominal)
                . ' ke ' . $refund->tujuan() . ', lalu konfirmasi di detail reservasi.',
                $this->urlPemilik($r));
        }, 3);
    }

    /** Pemilik mengonfirmasi DP sudah ditransfer balik ke pelanggan. */
    public function selesaikanRefund(Reservasi $r, ?string $catatan = null): void
    {
        DB::transaction(function () use ($r, $catatan) {
            $r = Reservasi::with('pembayaran')->lockForUpdate()->findOrFail($r->id);
            $refund = $r->pembayaran ? PengembalianDana::lockForUpdate()->where('Id_Pembayaran', $r->pembayaran->Id_Pembayaran)->first() : null;
            if (! $refund || $refund->Status !== 'diproses') {
                $this->gagal($refund?->Status === 'menunggu_data'
                    ? 'Pelanggan belum mengisi rekening tujuan pengembalian.'
                    : 'Tidak ada pengembalian DP yang perlu dikonfirmasi.');
            }
            $catatan = trim((string) $catatan);
            $refund->update(['Status' => 'selesai', 'Selesai_Pada' => now(), 'Catatan' => $catatan ?: null]);
            $r->pembayaran->update(['status' => 'dikembalikan']);

            $this->kabari($r->user, 'DP sudah dikembalikan',
                $this->rp($refund->Nominal) . ' telah ditransfer ke ' . $refund->tujuan() . ' · ' . $this->infoSlot($r) . '.'
                . ($catatan ? ' Catatan kafe: ' . rtrim($catatan, '.') . '.' : ''),
                $this->urlPelanggan($r));
        }, 3);
    }

    /** Bayar DP. Return false jika sudah lewat batas bayar (reservasi otomatis dibatalkan). */
    public function bayar(Reservasi $r, string $metode): bool
    {
        return DB::transaction(function () use ($r, $metode) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'disetujui') {
                $this->gagal('Reservasi belum disetujui atau sudah diproses.');
            }
            if ($r->batas_bayar->isPast()) {
                $this->batalkanInternal($r, 'Melewati batas waktu pembayaran (' . self::BATAS_BAYAR_MENIT . ' menit)', 'kedaluwarsa');
                return false;
            }
            Pembayaran::where('Id_Reservasi', $r->id)->update([
                'Metode' => $metode, 'Status' => 'lunas', 'Dibayar_Pada' => now(),
            ]);
            $r->update(['Status' => 'terkonfirmasi']);

            $this->kabari($r->user, 'Pembayaran DP berhasil',
                'Reservasi terkonfirmasi: ' . $this->infoSlot($r) . '.',
                $this->urlPelanggan($r));

            $this->kabari($r->kafe->pemilik, 'DP diterima',
                $r->user->name . ' · ' . $r->jumlah_orang . ' orang · ' . $this->infoSlot($r) . '. Siapkan ' . ($r->labelMeja() ?? 'meja') . '.',
                $this->urlPemilik($r));

            return true;
        }, 3);
    }

    /** Batalkan reservasi yang lewat batas bayar tanpa DP. */
    public function batalkanKedaluwarsa(): int
    {
        $ids = Reservasi::where('Status', 'disetujui')->where('Batas_Bayar', '<', now())->pluck('Id_Reservasi');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $r = Reservasi::lockForUpdate()->find($id);
                if ($r && $r->status === 'disetujui' && $r->batas_bayar->isPast()) {
                    $this->batalkanInternal($r, 'Melewati batas waktu pembayaran (' . self::BATAS_BAYAR_MENIT . ' menit)', 'kedaluwarsa');
                    $this->kabari($r->user, 'Reservasi dibatalkan otomatis',
                        'DP tidak dibayar tepat waktu · ' . $this->infoSlot($r) . '.',
                        $this->urlPelanggan($r));
                    $this->kabari($r->kafe->pemilik, 'Slot dilepas, DP tidak dibayar',
                        $r->user->name . ' · ' . $this->infoSlot($r) . '.',
                        $this->urlPemilik($r));
                }
            }, 3);
        }

        return $ids->count();
    }

    /**
     * Sistem memproses antrean (FIFO ketat): selama meja yang tersisa cukup untuk rombongan
     * antrean PALING DEPAN, antrean itu dinaikkan ke "giliran" (meja ditahan) dan menunggu
     * acc pemilik maksimal 30 menit. Antrean di belakang tidak boleh menyalip.
     * Tidak ada yang dimajukan bila slot sudah dimulai.
     *
     * Catatan: batas acc giliran disimpan di kolom Batas_Bayar reservasi (status "waiting_list"),
     * karena tabel waiting_list tidak punya kolom waktu tambahan. Kolom itu ditimpa batas bayar DP
     * saat antrean di-acc.
     */
    public function majukanAntrean(int $slotId, string $tanggal): void
    {
        DB::transaction(function () use ($slotId, $tanggal) {
            $slot = SlotWaktu::lockForUpdate()->findOrFail($slotId);
            if (now()->gte($slot->mulaiPada($tanggal))) {
                return;
            }

            while (true) {
                $w = WaitingList::with('reservasi.user', 'reservasi.kafe.pemilik', 'reservasi.slot')
                    ->where('Id_Slot', $slotId)
                    ->whereDate('Tanggal', $tanggal)
                    ->where('Status', 'menunggu')
                    ->orderBy('Masuk_Pada')->orderBy('Id_Waiting')
                    ->lockForUpdate()->first();

                if (! $w) break;
                $rencana = $slot->rencanaMeja($tanggal, (int) $w->reservasi->jumlah_orang);
                if (! $rencana) break;

                $w->reservasi->simpanMeja($rencana);   // meja ditahan untuk antrean ini
                $w->update(['Status' => 'giliran']);
                $w->reservasi->update(['batas_bayar' => now()->addMinutes(self::BATAS_GILIRAN_MENIT)]);
                $batas = $w->reservasi->batas_bayar->format('H.i');

                $this->kabari($w->reservasi->user, 'Meja tersedia, giliran Anda',
                    $this->infoSlot($w->reservasi) . '. Kafe akan meng-acc paling lambat pukul ' . $batas . ', lalu tagihan DP dikirim.',
                    route('waitinglist.index'));
                $this->kabari($w->reservasi->kafe->pemilik, 'Waiting list siap divalidasi',
                    $w->reservasi->user->name . ' · ' . $this->infoSlot($w->reservasi)
                    . '. Acc sebelum pukul ' . $batas . ', setelah itu disetujui otomatis.',
                    route('pemilik.waitinglist.index'));
            }
        }, 3);
    }

    /**
     * Pemilik meng-acc pelanggan dari waiting list. Hanya antrean berstatus "giliran"
     * (meja sudah ditahan untuknya), sehingga acc tidak pernah menyebabkan overbooking.
     */
    public function validasiWaiting(WaitingList $w): void
    {
        DB::transaction(function () use ($w) {
            $w = WaitingList::lockForUpdate()->findOrFail($w->id);
            if ($w->status !== 'giliran') {
                $this->gagal($w->status === 'menunggu'
                    ? 'Antrean ini belum mendapat meja. Acc bisa dilakukan setelah ada meja kosong (status Giliran).'
                    : 'Antrean ini sudah tidak aktif.');
            }

            $w->update(['Status' => 'disetujui']);
            $this->buatTagihanDp(Reservasi::lockForUpdate()->findOrFail($w->reservasi_id));
        }, 3);
    }

    /** Pemilik membatalkan reservasi yang sudah disetujui / lunas (mis. kafe tutup mendadak). DP dikembalikan penuh. */
    public function batalkanOlehPemilik(Reservasi $r, string $alasan): void
    {
        DB::transaction(function () use ($r, $alasan) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            if (! $r->bolehDibatalkanPemilik()) {
                $this->gagal('Hanya reservasi yang sudah disetujui dan slotnya belum dimulai yang bisa dibatalkan.');
            }

            $alasan = rtrim(trim($alasan), '.');
            $this->batalkanInternal($r, 'Dibatalkan oleh kafe: ' . $alasan, 'batal');
            $refund = $r->pembayaran?->pengembalian;

            $this->kabari($r->user, 'Reservasi dibatalkan oleh kafe',
                $this->infoSlot($r) . '. Alasan: ' . $alasan . '.'
                . ($refund ? ' DP ' . $this->rp($refund->Nominal) . ' dikembalikan penuh: isi rekening / e-wallet tujuan di detail reservasi.' : ''),
                $this->urlPelanggan($r));
        }, 3);
    }

    /**
     * Semua proses otomatis berbasis waktu. Dipanggil oleh scheduler tiap menit
     * dan saat halaman reservasi / waiting list dibuka.
     */
    public function prosesOtomatis(): int
    {
        return $this->batalkanKedaluwarsa()
            + $this->akhiriAntreanLewat()
            + $this->batalkanTanpaVerifikasi()
            + $this->accGiliranOtomatis()
            + $this->kirimPengingat();
    }

    /** Antrean yang belum mendapat meja hingga slot dimulai otomatis berakhir. */
    public function akhiriAntreanLewat(): int
    {
        $ids = WaitingList::whereIn('Status', WaitingList::AKTIF)
            ->whereDate('Tanggal', '<=', today())->pluck('Id_Waiting');

        $n = 0;
        foreach ($ids as $id) {
            $n += DB::transaction(function () use ($id) {
                $w = WaitingList::with('slot')->lockForUpdate()->find($id);
                if (! $w || ! in_array($w->status, WaitingList::AKTIF)
                    || now()->lt($w->slot->mulaiPada($w->tanggal->toDateString()))) {
                    return 0;
                }
                $r = Reservasi::lockForUpdate()->findOrFail($w->reservasi_id);
                $this->batalkanInternal($r, 'Waiting list berakhir: slot sudah dimulai', 'batal');
                $this->kabari($r->user, 'Waiting list berakhir',
                    'Belum ada meja hingga slot dimulai · ' . $this->infoSlot($r) . '.',
                    $this->urlPelanggan($r));
                return 1;
            }, 3);
        }
        return $n;
    }

    /** Reservasi "menunggu" yang tidak diverifikasi hingga 60 menit sebelum slot dimulai otomatis dibatalkan. */
    public function batalkanTanpaVerifikasi(): int
    {
        $ids = Reservasi::where('Status', 'menunggu')
            ->whereDate('Tanggal', '<=', today()->addDay())->pluck('Id_Reservasi');

        $n = 0;
        foreach ($ids as $id) {
            $n += DB::transaction(function () use ($id) {
                $r = Reservasi::lockForUpdate()->find($id);
                if (! $r || $r->status !== 'menunggu'
                    || now()->lt($r->mulaiPada()->subMinutes(self::BATAS_VERIFIKASI_MENIT))) {
                    return 0;
                }
                $r->update(['Status' => 'dibatalkan', 'alasan_batal' => 'Tidak diverifikasi kafe hingga ' . self::BATAS_VERIFIKASI_MENIT . ' menit sebelum slot dimulai']);
                $this->kabari($r->user, 'Reservasi dibatalkan otomatis',
                    'Kafe belum memverifikasi reservasi hingga batas waktu · ' . $this->infoSlot($r) . '. Tidak ada DP yang dibayar.',
                    $this->urlPelanggan($r));
                $this->kabari($r->kafe->pemilik, 'Reservasi dibatalkan, tidak diverifikasi',
                    $r->user->name . ' · ' . $this->infoSlot($r) . '.',
                    $this->urlPemilik($r));
                return 1;
            }, 3);
        }
        return $n;
    }

    /** Antrean "giliran" yang tidak di-acc pemilik dalam 30 menit di-acc otomatis (tagihan DP dikirim). */
    public function accGiliranOtomatis(): int
    {
        $ids = WaitingList::where('Status', 'giliran')
            ->whereHas('reservasi', fn ($q) => $q->where('Batas_Bayar', '<', now()))
            ->pluck('Id_Waiting');

        $n = 0;
        foreach ($ids as $id) {
            $n += DB::transaction(function () use ($id) {
                $w = WaitingList::lockForUpdate()->find($id);
                $r = $w ? Reservasi::lockForUpdate()->find($w->reservasi_id) : null;
                if (! $r || $w->status !== 'giliran' || ! $r->batas_bayar || $r->batas_bayar->isFuture()) {
                    return 0;
                }
                $w->update(['Status' => 'disetujui']);
                $this->buatTagihanDp($r);
                $this->kabari($r->kafe->pemilik, 'Waiting list disetujui otomatis',
                    $r->user->name . ' · ' . $this->infoSlot($r) . '. Tidak di-acc dalam ' . self::BATAS_GILIRAN_MENIT . ' menit, tagihan DP dikirim otomatis.',
                    $this->urlPemilik($r));
                return 1;
            }, 3);
        }
        return $n;
    }

    /** Pengingat untuk reservasi terkonfirmasi: H-1 (24 jam) dan 2 jam sebelum slot dimulai. Masing-masing sekali. */
    public function kirimPengingat(): int
    {
        $daftar = Reservasi::with(['slot', 'kafe', 'user'])
            ->where('Status', 'terkonfirmasi')
            ->whereDate('Tanggal', '>=', today())
            ->whereDate('Tanggal', '<=', today()->addDay())
            ->get();

        $n = 0;
        foreach ($daftar as $r) {
            $mulai = $r->mulaiPada();
            if (now()->gte($mulai) || ! $r->user) continue;

            $menit = now()->diffInMinutes($mulai);
            if ($menit <= self::PENGINGAT_DEKAT_MENIT) {
                $kunci = 'pengingat-dekat-' . $r->id;
                $judul = 'Pengingat: reservasi sebentar lagi';
            } elseif ($menit <= self::PENGINGAT_H1_MENIT) {
                $kunci = 'pengingat-h1-' . $r->id;
                $judul = 'Pengingat reservasi';
            } else {
                continue;
            }

            $terkirim = $r->user->notifications()->where('data', 'like', '%"kunci":"' . $kunci . '"%')->exists();
            if ($terkirim) continue;

            $this->kabari($r->user, $judul,
                $this->infoSlot($r) . ' untuk ' . $r->jumlah_orang . ' orang. Datang tepat waktu ya, DP tidak dikembalikan jika tidak datang.',
                $this->urlPelanggan($r), $kunci);
            $n++;
        }
        return $n;
    }

    /**
     * Pemilik menandai kehadiran pelanggan mulai hari H.
     * Hadir -> "selesai"; tidak datang -> "tidak_datang" (DP tidak dikembalikan).
     */
    public function tandaiKehadiran(Reservasi $r, bool $hadir): void
    {
        DB::transaction(function () use ($r, $hadir) {
            $r = Reservasi::lockForUpdate()->findOrFail($r->id);
            if (! $r->bolehDitandaiKehadiran()) {
                $this->gagal('Kehadiran bisa ditandai mulai hari H untuk reservasi yang DP-nya lunas.');
            }
            $r->update(['Status' => $hadir ? 'selesai' : 'tidak_datang']);

            if (! $hadir) {
                $this->kabari($r->user, 'Tercatat tidak datang', $this->infoSlot($r) . '.', $this->urlPelanggan($r));
            }
        }, 3);
    }

    /** Pemilik mengeluarkan pelanggan dari waiting list (tidak terikat aturan H-1). */
    public function keluarkanWaiting(WaitingList $w): void
    {
        DB::transaction(function () use ($w) {
            $w = WaitingList::lockForUpdate()->findOrFail($w->id);
            if (! in_array($w->status, WaitingList::AKTIF)) {
                $this->gagal('Antrean ini sudah tidak aktif.');
            }
            $r = Reservasi::lockForUpdate()->findOrFail($w->reservasi_id);
            $this->batalkanInternal($r, 'Dikeluarkan dari waiting list oleh pemilik', 'batal');
            $this->kabari($r->user, 'Dikeluarkan dari waiting list',
                $this->infoSlot($r) . '.',
                $this->urlPelanggan($r));
        }, 3);
    }
}
