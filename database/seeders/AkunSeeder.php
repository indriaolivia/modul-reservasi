<?php

namespace Database\Seeders;

use App\Models\Kafe;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun uji TENO (login pakai username). Aman dijalankan berulang:
 *   php artisan db:seed --class=AkunSeeder
 *
 * Kafe dibagi rata (bergiliran) ke akun pemilik sesuai urutan di bawah,
 * supaya setiap pemilik punya kafe dan bisa melihat "Reservasi Masuk".
 */
class AkunSeeder extends Seeder
{
    /** [username, password] */
    private const PELANGGAN = [
        ['marpel', 'marpel'],
        ['user',   'user'],
        ['user2',  'user2'],
    ];

    private const PEMILIK = [
        ['NDI',     'andi123'],
        ['budi',    'budi'],
        ['mamat',   'mamat'],
        ['junaedi', 'juned'],
        ['kumar',   'kumar'],
        ['heri',    'heri'],
        ['akmal',   'akmal'],
    ];

    public function run(): void
    {
        foreach (self::PELANGGAN as [$un, $pw]) {
            $this->akun($un, $pw, 'pelanggan');
        }

        $pemilik = array_map(fn ($a) => $this->akun($a[0], $a[1], 'pemilik'), self::PEMILIK);

        Kafe::withTrashed()->orderBy('Id_Kafe')->get()->each(function (Kafe $kafe, int $i) use ($pemilik) {
            $kafe->update(['Id_Pemilik_Kafe' => $pemilik[$i % count($pemilik)]->Id_User]);
        });
    }

    private function akun(string $username, string $password, string $role): User
    {
        $user = User::firstOrNew(['Username' => $username]);
        $user->fill([
            'Nama'     => $user->Nama ?: ucfirst($username),
            'Email'    => $user->Email ?: strtolower($username) . '@contoh.test',
            'Password' => $password, // di-hash oleh cast 'hashed'
            'Role'     => $role,
        ])->save();

        return $user;
    }
}
