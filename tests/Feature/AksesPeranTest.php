<?php

namespace Tests\Feature;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesPeranTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role, bool $aktif = true): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role.'-'.uniqid().'@kb.test',
            'password' => 'password',
            'role' => $role,
            'is_active' => $aktif,
        ]);
    }

    private function kunjungan(User $bidan): Kunjungan
    {
        $peserta = Peserta::create(['kode_peserta' => 'KB-001', 'nama' => 'Peserta Uji', 'alamat' => 'Alamat']);

        return Kunjungan::create([
            'peserta_id' => $peserta->id,
            'bidan_id' => $bidan->id,
            'tanggal_kunjungan' => '2026-01-10',
        ]);
    }

    public function test_pasien_tidak_dapat_mengakses_panel_web(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($this->akun('pasien')->canAccessPanel($panel));
    }

    public function test_admin_dan_bidan_aktif_dapat_mengakses_panel(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertTrue($this->akun('admin')->canAccessPanel($panel));
        $this->assertTrue($this->akun('bidan')->canAccessPanel($panel));
    }

    public function test_akun_nonaktif_tidak_dapat_mengakses_panel(): void
    {
        $this->assertFalse($this->akun('bidan', false)->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_hanya_bidan_yang_dapat_menghapus_kunjungan(): void
    {
        $admin = $this->akun('admin');
        $bidan = $this->akun('bidan');
        $kunjungan = $this->kunjungan($bidan);

        $this->assertTrue($admin->can('update', $kunjungan));
        $this->assertFalse($admin->can('delete', $kunjungan));
        $this->assertTrue($bidan->can('delete', $kunjungan));
    }

    public function test_hanya_admin_yang_mengelola_pengguna_dan_melihat_log(): void
    {
        $admin = $this->akun('admin');
        $bidan = $this->akun('bidan');

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertFalse($bidan->can('viewAny', User::class));
        $this->assertTrue($admin->can('viewAny', \App\Models\LogAktivitas::class));
        $this->assertFalse($bidan->can('viewAny', \App\Models\LogAktivitas::class));
    }

    public function test_jadwal_kontrol_tidak_dibuat_manual(): void
    {
        $this->assertFalse($this->akun('admin')->can('create', JadwalKontrol::class));
        $this->assertFalse($this->akun('bidan')->can('create', JadwalKontrol::class));
    }

    public function test_metode_kb_hanya_dikelola_admin_dan_dapat_dilihat_bidan(): void
    {
        $metode = MetodeKb::create(['nama' => 'Uji', 'kategori' => 'Suntik']);

        $this->assertTrue($this->akun('bidan')->can('view', $metode));
        $this->assertFalse($this->akun('bidan')->can('update', $metode));
        $this->assertTrue($this->akun('admin')->can('update', $metode));
    }

    public function test_pembuatan_peserta_tercatat_di_log_aktivitas(): void
    {
        $this->actingAs($this->akun('admin'));

        $peserta = Peserta::create(['kode_peserta' => 'KB-009', 'nama' => 'Peserta Log', 'alamat' => 'Alamat']);

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'tambah',
            'tabel' => 'peserta',
            'record_id' => $peserta->id,
        ]);
    }
}
