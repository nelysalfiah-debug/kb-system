<?php

namespace Tests\Feature;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use Database\Seeders\MetodeKbSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KunjunganJadwalTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(): array
    {
        $this->seed(MetodeKbSeeder::class);

        $bidan = User::create([
            'name' => 'Bidan Uji', 'email' => 'bidan-uji@kb.test',
            'password' => 'password', 'role' => User::ROLE_BIDAN,
        ]);
        $peserta = Peserta::create([
            'kode_peserta' => 'KB-001', 'nama' => 'Peserta Uji', 'alamat' => 'Alamat Uji',
        ]);

        return [$bidan, $peserta];
    }

    private function kunjungan(Peserta $peserta, User $bidan, string $metode, string $tanggal): Kunjungan
    {
        return Kunjungan::create([
            'peserta_id' => $peserta->id,
            'bidan_id' => $bidan->id,
            'metode_kb_id' => MetodeKb::where('nama', $metode)->value('id'),
            'tanggal_kunjungan' => $tanggal,
        ]);
    }

    public function test_tanggal_kembali_dan_jadwal_dibuat_otomatis_dari_metode_suntik(): void
    {
        [$bidan, $peserta] = $this->siapkan();

        $kunjungan = $this->kunjungan($peserta, $bidan, 'Depo', '2026-01-10');

        // Depo = 86 hari -> 2026-04-06
        $this->assertSame('2026-04-06', $kunjungan->fresh()->tanggal_kembali->toDateString());

        $jadwal = JadwalKontrol::where('kunjungan_asal_id', $kunjungan->id)->first();
        $this->assertNotNull($jadwal);
        $this->assertSame('menunggu', $jadwal->status);
        $this->assertSame('2026-04-06', $jadwal->tanggal_jadwal->toDateString());
    }

    public function test_kunjungan_dalam_toleransi_menandai_jadwal_datang(): void
    {
        [$bidan, $peserta] = $this->siapkan();

        $pertama = $this->kunjungan($peserta, $bidan, 'Depo', '2026-01-10');
        $kedua = $this->kunjungan($peserta, $bidan, 'Depo', '2026-04-10'); // terlambat 4 hari

        $jadwal = JadwalKontrol::where('kunjungan_asal_id', $pertama->id)->first();
        $this->assertSame('datang', $jadwal->status);
        $this->assertSame($kedua->id, $jadwal->kunjungan_realisasi_id);
    }

    public function test_kunjungan_melewati_toleransi_menandai_jadwal_terlambat(): void
    {
        [$bidan, $peserta] = $this->siapkan();

        $pertama = $this->kunjungan($peserta, $bidan, 'Cyclo', '2026-01-10'); // jadwal 2026-02-08
        $this->kunjungan($peserta, $bidan, 'Cyclo', '2026-02-20');            // terlambat 12 hari

        $jadwal = JadwalKontrol::where('kunjungan_asal_id', $pertama->id)->first();
        $this->assertSame('terlambat', $jadwal->status);
    }

    public function test_tanggal_kembali_manual_tidak_ditimpa(): void
    {
        [$bidan, $peserta] = $this->siapkan();

        $kunjungan = Kunjungan::create([
            'peserta_id' => $peserta->id,
            'bidan_id' => $bidan->id,
            'metode_kb_id' => MetodeKb::where('nama', 'Depo')->value('id'),
            'tanggal_kunjungan' => '2026-01-10',
            'tanggal_kembali' => '2026-04-01',
        ]);

        $this->assertSame('2026-04-01', $kunjungan->fresh()->tanggal_kembali->toDateString());
    }

    public function test_pil_tanpa_interval_tidak_membuat_jadwal(): void
    {
        [$bidan, $peserta] = $this->siapkan();

        $kunjungan = $this->kunjungan($peserta, $bidan, 'Pil KB', '2026-01-10');

        $this->assertNull($kunjungan->fresh()->tanggal_kembali);
        $this->assertSame(0, JadwalKontrol::where('kunjungan_asal_id', $kunjungan->id)->count());
    }
}
