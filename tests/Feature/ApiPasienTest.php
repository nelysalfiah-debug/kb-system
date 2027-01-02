<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPasienTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role, string $email): User
    {
        return User::create(['name' => 'Uji', 'email' => $email, 'password' => 'password', 'role' => $role, 'is_active' => true]);
    }

    public function test_login_hanya_untuk_pasien(): void
    {
        $this->akun('pasien', 'a@uji.test');
        $this->akun('bidan', 'b@uji.test');

        $this->postJson('/api/login', ['email' => 'a@uji.test', 'password' => 'password'])->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/login', ['email' => 'b@uji.test', 'password' => 'password'])->assertUnauthorized();
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/riwayat')->assertUnauthorized();
    }

    public function test_pasien_hanya_melihat_datanya_sendiri(): void
    {
        $bidan = $this->akun('bidan', 'b@uji.test');
        $a = $this->akun('pasien', 'a@uji.test');
        $b = $this->akun('pasien', 'c@uji.test');
        $metode = MetodeKb::create(['nama' => 'Cyclo', 'kategori' => 'Suntik', 'interval_hari' => 29]);

        foreach ([[$a, 'KB-901', '2026-01-10'], [$b, 'KB-902', '2026-02-20']] as [$akun, $kode, $tanggal]) {
            $peserta = Peserta::create(['user_id' => $akun->id, 'kode_peserta' => $kode, 'nama' => $kode, 'alamat' => 'x']);
            Kunjungan::create(['peserta_id' => $peserta->id, 'bidan_id' => $bidan->id, 'metode_kb_id' => $metode->id,
                'status_peserta' => 'baru', 'tanggal_kunjungan' => $tanggal]);
        }

        Sanctum::actingAs($a);
        $this->getJson('/api/riwayat')->assertOk()->assertJsonCount(1, 'data')
            ->assertSee('10-01-2026')->assertDontSee('20-02-2026');
    }
}
