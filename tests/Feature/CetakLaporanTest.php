<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use App\Services\LaporanBulanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CetakLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $role.'@uji.test',
            'password' => 'password', 'role' => $role, 'is_active' => true,
        ]);
    }

    /** Peserta dengan dua kunjungan suntik: jadwal pertama 9 Februari, datang 1 Maret. */
    private function contoh(User $bidan): Peserta
    {
        $metode = MetodeKb::create(['nama' => 'Cyclo', 'kategori' => 'Suntik', 'interval_hari' => 30]);
        $peserta = Peserta::create(['kode_peserta' => 'KB-001', 'nama' => 'Peserta Uji', 'alamat' => 'Alamat']);

        foreach (['2026-01-10' => 'baru', '2026-03-01' => 'ulangan'] as $tanggal => $status) {
            Kunjungan::create([
                'peserta_id' => $peserta->id, 'bidan_id' => $bidan->id, 'metode_kb_id' => $metode->id,
                'status_peserta' => $status, 'tanggal_kunjungan' => $tanggal,
            ]);
        }

        return $peserta;
    }

    public function test_rekap_bulanan_menghitung_metode_dan_keterlambatan(): void
    {
        $this->contoh($this->akun('bidan'));
        $layanan = new LaporanBulanan();

        $januari = $layanan->susun('2026-01');
        $this->assertSame(1, $januari['jumlah_kunjungan']);
        $this->assertSame(1, $januari['per_metode']['Cyclo']['baru']);

        $februari = $layanan->susun('2026-02');
        $this->assertSame(0, $februari['jumlah_kunjungan']);
        $this->assertSame(1, $februari['jadwal']['terlambat']);
        $this->assertSame(100.0, $februari['jadwal']['persen_terlambat']);
    }

    public function test_bidan_dapat_membuka_cetakan(): void
    {
        $bidan = $this->akun('bidan');
        $peserta = $this->contoh($bidan);

        $this->actingAs($bidan)->get(route('cetak.riwayat', $peserta))->assertOk()->assertSee('Peserta Uji');
        $this->actingAs($bidan)->get(route('cetak.laporan', ['bulan' => '2026-01']))->assertOk()->assertSee('Cyclo');
    }

    public function test_pasien_tidak_dapat_membuka_cetakan(): void
    {
        $peserta = $this->contoh($this->akun('bidan'));

        $this->actingAs($this->akun('pasien'))->get(route('cetak.riwayat', $peserta))->assertForbidden();
    }
}
