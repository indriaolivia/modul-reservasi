<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamOperasional extends Model
{
    protected $table = 'jam_operasional';
    protected $primaryKey = 'Id_Jam';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['Libur' => 'boolean'];

    private function menit(?string $jam): int
    {
        if (! $jam) {
            return 0;
        }
        [$h, $m] = array_map('intval', explode(':', $jam));
        return $h * 60 + $m;
    }

    public function bukaMenit(): int
    {
        return $this->menit($this->Jam_Buka);
    }

    public function tutupMenit(): int
    {
        return $this->menit($this->Jam_Tutup);
    }

    public function melewatiTengahMalam(): bool
    {
        return $this->Jam_Buka && $this->Jam_Tutup && $this->tutupMenit() <= $this->bukaMenit();
    }

    public function bukaLabel(): string
    {
        return substr((string) $this->Jam_Buka, 0, 5);
    }

    public function tutupLabel(): string
    {
        return substr((string) $this->Jam_Tutup, 0, 5);
    }
}
