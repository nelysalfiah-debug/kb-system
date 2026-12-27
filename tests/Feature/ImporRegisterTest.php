<?php

namespace Tests\Feature;

use App\Models\JadwalKontrol;
use App\Models\Peserta;
use App\Services\PrediksiKeterlambatan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImporRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        PrediksiKeterlambatan::reset();
    }

    public function test_impor_csv_sintetis_menghasilkan_data_latih_dan_prediksi(): void
    {
        $path = storage_path('framework/testing/register_uji.csv');

        @mkdir(dirname($path), 0777, true);

        $rows = [
            'kode_peserta,wilayah,tanggal_kunjungan,metode,bb,sistolik,diastolik,tanggal_kembali',
        ];

        // Membuat 24 peserta dengan dua kunjungan masing-masing.
        for ($i = 1; $i <= 24; $i++) {
            $kode = 'KB-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $wilayah = $i % 2 === 0 ? 'tanjung raya' : 'batin lalang';

            $rows[] = "$kode,$wilayah,2026-01-10,Depo,55,110,70,2026-04-06";

            // 12 peserta tepat waktu, 12 peserta terlambat.
            $tanggalKedua = $i <= 12 ? '2026-04-10' : '2026-04-20';

            $rows[] = "$kode,$wilayah,$tanggalKedua,Depo,56,120,80,";
        }

        file_put_contents($path, implode(PHP_EOL, $rows) . PHP_EOL);

        $this->artisan('kb:impor-register', ['file' => $path])
            ->assertSuccessful();

        $this->assertSame(24, Peserta::count());

        PrediksiKeterlambatan::reset();

        [$sampel, $label] = PrediksiKeterlambatan::instance()->dataLatih();

        $this->assertCount(24, $sampel);
        $this->assertSame(12, array_sum($label));

        $layanan = PrediksiKeterlambatan::instance();
        $ringkasan = $layanan->ringkasan();

        $this->assertTrue($ringkasan['tersedia']);
        $this->assertEqualsWithDelta(0.5, $ringkasan['ambang'], 1e-9);

        $jadwal = JadwalKontrol::with('kunjunganAsal.metode')
            ->where('status', 'menunggu')
            ->whereHas('kunjunganAsal', fn ($q) => $q->whereNotNull('metode_kb_id'))
            ->firstOrFail();

        $hasil = $layanan->prediksi($jadwal);

        $this->assertNotNull($hasil);
        $this->assertGreaterThanOrEqual(0.0, $hasil['peluang']);
        $this->assertLessThanOrEqual(1.0, $hasil['peluang']);

        @unlink($path);
    }
}