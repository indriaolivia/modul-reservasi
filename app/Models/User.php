<?php

namespace App\Models;

use App\Models\Concerns\KolomAlias;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Tabel `user` (database teno): Id_User, Nama, Email, Username, No_Telp,
 * Password, Role, Foto_Profil. Tidak ada kolom timestamps / remember_token.
 */
class User extends Authenticatable
{
    use Notifiable, KolomAlias;

    protected $table = 'user';
    protected $primaryKey = 'Id_User';
    public $timestamps = false;

    /** Tabel tidak punya kolom remember_token. */
    protected $rememberTokenName = '';

    /** Kosong agar alias (name, email, ...) bisa diisi lewat create()/fill(). */
    protected $guarded = [];

    protected $hidden = ['Password'];

    protected const ALIAS = [
        'id'       => 'Id_User',
        'name'     => 'Nama',
        'email'    => 'Email',
        'username' => 'Username',
        'password' => 'Password',
        'role'     => 'Role',
    ];

    protected function casts(): array
    {
        return [
            'Password' => 'hashed',
        ];
    }

    public function getAuthPasswordName()
    {
        return 'Password';
    }

    /** Tidak ada verifikasi email di skema ini. */
    public function hasVerifiedEmail()
    {
        return true;
    }

    /* ---------- modul pencarian ---------- */

    public function favorit()
    {
        return $this->hasMany(Favorit::class, 'Id_User', 'Id_User');
    }

    public function preferensi()
    {
        return $this->hasOne(PreferensiPengguna::class, 'Id_User', 'Id_User');
    }

    /* ---------- modul reservasi ---------- */

    public function kafeDimiliki()
    {
        return $this->hasMany(Kafe::class, 'Id_Pemilik_Kafe', 'Id_User');
    }

    public function isPemilik(): bool
    {
        return $this->Role === 'pemilik';
    }
}
