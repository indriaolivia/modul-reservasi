<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi di dalam aplikasi (disimpan di tabel notifications). */
class InfoReservasi extends Notification
{
    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $url = null,
        public ?string $kunci = null, // penanda unik, mis. pengingat agar tidak terkirim dua kali
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_filter(
            ['judul' => $this->judul, 'pesan' => $this->pesan, 'url' => $this->url, 'kunci' => $this->kunci],
            fn ($v) => $v !== null
        ) + ['url' => null];
    }
}
