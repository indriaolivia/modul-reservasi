<?php

namespace Tests\Feature;

use App\Models\Favorit;
use App\Models\Kafe;
use App\Models\User;
use App\Services\PencarianKafe;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PencarianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function cari(array $in, ?Carbon $now = null)
    {
        $svc = app(PencarianKafe::class);
        return $svc->cari($svc->bersihkan($in + ['kirim' => 1]), $now);
    }

    public function test_halaman_publik_dapat_dibuka_tanpa_login(): void
    {
        foreach (['/', '/kafe', '/kafe/1', '/peta', '/login', '/register', '/api/kafe'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_favorit_perlu_login(): void
    {
        $this->get('/favorit')->assertRedirect('/login');
        $this->postJson('/favorit/toggle', ['Id_Kafe' => 1])->assertUnauthorized();
    }

    public function test_detail_kafe_menampilkan_data_lengkap(): void
    {
        $k = Kafe::where('Nama_Kafe', 'Kemenady Coffee & Co-Working Space')->first();
        $this->get('/kafe/' . $k->Id_Kafe)
            ->assertOk()
            ->assertSee('Fasilitas')->assertSee('Jam operasional')->assertSee('Menu andalan')
            ->assertSee('Penilaian dan ulasan')->assertSee('Lokasi dan kontak')->assertSee('Ruang meeting')
            ->assertSee('Rp 20 rb - Rp 60 rb');
    }

    public function test_kafe_tidak_terverifikasi_tidak_muncul(): void
    {
        $k = Kafe::first();
        $k->update(['Status_Validasi' => 'Draft']);
        $this->get('/kafe/' . $k->Id_Kafe)->assertNotFound();
        $this->assertFalse($this->cari([])->contains('Id_Kafe', $k->Id_Kafe));
    }

    public function test_filter_fasilitas_wajib_dan_budget(): void
    {
        $hasil = $this->cari(['fasilitas' => [\App\Models\Fasilitas::where('Nama_Fasilitas', 'Ruang meeting')->value('Id_Fasilitas')], 'fasilitas_wajib' => 1]);
        $this->assertSame(['Kemenady Coffee & Co-Working Space'], $hasil->pluck('Nama_Kafe')->all());

        $hasil = $this->cari(['budget' => 12000]);
        $this->assertSame(['Kedai Kopi Uncle Jo'], $hasil->pluck('Nama_Kafe')->all());
    }

    public function test_filter_wilayah_kategori_rating_dan_kata_kunci(): void
    {
        $this->assertSame(['Dailydose Coffee & Eatery'], $this->cari(['kecamatan' => ['Bogor Utara']])->pluck('Nama_Kafe')->all());
        $this->assertTrue($this->cari(['rating_min' => 4.5])->every(fn ($k) => $k->Rating_Kafe >= 4.5));
        $this->assertSame(['Popolo Coffee'], $this->cari(['q' => 'popolo'])->pluck('Nama_Kafe')->all());
    }

    public function test_meja_tersedia_menyaring_kafe_penuh(): void
    {
        $id = Kafe::where('Nama_Kafe', 'Maraca Books and Coffee')->value('Id_Kafe');
        \App\Models\KetersediaanMeja::where('Id_Kafe', $id)->update(['Meja_Tersedia' => 0]);
        $nama = $this->cari(['meja_tersedia' => 1])->pluck('Nama_Kafe');
        $this->assertFalse($nama->contains('Maraca Books and Coffee'));
        $this->assertTrue($nama->contains('Popolo Coffee'));
    }

    public function test_filter_jarak_dan_urutan_terdekat(): void
    {
        $in = ['lat' => -6.595038, 'lng' => 106.816635, 'urut' => 'terdekat'];
        $hasil = $this->cari($in);
        $jarak = $hasil->pluck('jarak_m')->all();
        $sorted = $jarak; sort($sorted);
        $this->assertSame($sorted, $jarak);

        $dekat = $this->cari($in + ['jarak_km' => 1]);
        $this->assertTrue($dekat->every(fn ($k) => $k->jarak_m <= 1000));
        $this->assertLessThan($hasil->count(), $dekat->count());
    }

    public function test_buka_sekarang_dan_jam_melewati_tengah_malam(): void
    {
        // jadikan Uncle Jo buka 15:00-02:00 pada Jumat agar uji lewat tengah malam berarti
        $uncleJo = Kafe::where('Nama_Kafe', 'Kedai Kopi Uncle Jo')->first();
        \Illuminate\Support\Facades\DB::table('jam_operasional')
            ->where('Id_Kafe', $uncleJo->Id_Kafe)->where('Hari', 5)->update(['Jam_Buka' => '15:00', 'Jam_Tutup' => '02:00']);
        $uncleJo = Kafe::with('jam')->find($uncleJo->Id_Kafe);

        $this->assertTrue($uncleJo->statusBuka(Carbon::parse('2026-11-07 01:00'))['buka']);  // Sabtu dini hari, lanjutan Jumat
        $this->assertFalse($uncleJo->statusBuka(Carbon::parse('2026-11-04 07:00'))['buka']); // Rabu sebelum buka (08:00)
        $this->assertTrue($uncleJo->statusBuka(Carbon::parse('2026-11-04 20:00'))['buka']);

        $popolo = Kafe::with('jam')->where('Nama_Kafe', 'Popolo Coffee')->first();
        $this->assertFalse($popolo->statusBuka(Carbon::parse('2026-11-08 12:00'))['buka']); // Minggu libur
        $this->assertTrue($popolo->statusBuka(Carbon::parse('2026-11-04 12:00'))['buka']);

        $buka = $this->cari(['buka_sekarang' => 1], Carbon::parse('2026-11-04 20:00'));
        $this->assertTrue($buka->every(fn ($k) => $k->status['buka'] === true));
        $tutup = $this->cari(['buka_sekarang' => 1], Carbon::parse('2026-11-04 04:00'));
        $this->assertCount(0, $tutup);
    }

    public function test_tujuan_memengaruhi_urutan_dan_skor_antara_0_dan_1(): void
    {
        $hasil = $this->cari(['tujuan' => \App\Models\TujuanKunjungan::where('Nama_Tujuan', 'Keluarga')->value('Id_Tujuan')]);
        foreach ($hasil as $k) {
            $this->assertGreaterThanOrEqual(0, $k->skor);
            $this->assertLessThanOrEqual(1, $k->skor);
        }
        $skor = $hasil->pluck('skor')->all();
        $sorted = $skor; rsort($sorted);
        $this->assertSame($sorted, $skor);
        $this->assertEqualsWithDelta(1.0, array_sum($this->cari(['tujuan' => 4])->first()->skor_detail['bobot']), 0.0001);
    }

    public function test_pengguna_login_menyimpan_preferensi_dan_hasil(): void
    {
        $user = User::where('Username', 'demo')->first();
        $this->actingAs($user)->get('/kafe?kirim=1&tujuan=2&budget=50000')->assertOk();

        $pref = $user->preferensi()->first();
        $this->assertNotNull($pref);
        $this->assertSame(50000, (int) $pref->Budget_Maks);
        $this->assertGreaterThan(0, $pref->hasil()->count());
        $this->assertSame(1, (int) $pref->hasil()->first()->Peringkat);
    }

    public function test_toggle_favorit(): void
    {
        $user = User::where('Username', 'demo')->first();
        $k = Kafe::first();
        $this->actingAs($user)->postJson('/favorit/toggle', ['Id_Kafe' => $k->Id_Kafe])->assertOk()->assertJson(['favorit' => true]);
        $this->assertSame(1, Favorit::where('Id_User', $user->Id_User)->count());
        $this->actingAs($user)->get('/favorit')->assertOk()->assertSee($k->Nama_Kafe);
        $this->actingAs($user)->postJson('/favorit/toggle', ['Id_Kafe' => $k->Id_Kafe])->assertOk()->assertJson(['favorit' => false]);
        $this->assertSame(0, Favorit::where('Id_User', $user->Id_User)->count());
    }

    public function test_login_dan_registrasi(): void
    {
        $this->post('/login', ['username' => 'demo', 'password' => 'demo123'])->assertRedirect('/kafe');
        $this->assertAuthenticated();
        auth()->logout();

        $this->post('/login', ['username' => 'demo', 'password' => 'salah'])->assertSessionHas('error');

        $this->post('/register', ['nama' => 'Tester', 'email' => 't@contoh.test', 'username' => 'tester1', 'password' => 'abcdef', 'password_confirmation' => 'abcdef'])
            ->assertRedirect('/kafe');
        $this->assertDatabaseHas('user', ['Username' => 'tester1']);
    }

    public function test_api_mengembalikan_skor_dan_bobot(): void
    {
        $this->getJson('/api/kafe?kirim=1&tujuan=2&budget=50000')
            ->assertOk()
            ->assertJsonStructure(['success', 'total', 'bobot', 'data' => [['Id_Kafe', 'Nama_Kafe', 'Skor', 'Bobot_Efektif']]]);
    }
}
