<?php

namespace Tests\Unit;

use App\Services\NaiveBayesKategorik;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NaiveBayesKategorikTest extends TestCase
{
    /**
     * Contoh yang dapat dihitung tangan (alpha = 1, dua kategori):
     *   data   : Cyclo, Cyclo, Depo, Cyclo, Depo
     *   label  : 1,     1,     0,    0,     0       (1 = terlambat)
     *   prior  : terlambat 2/5 = 0,4 ; tepat waktu 3/5 = 0,6
     *   P(Cyclo|terlambat)=(2+1)/(2+2)=0,75 ; P(Cyclo|tepat)=(1+1)/(3+2)=0,4
     */
    private function model(): NaiveBayesKategorik
    {
        $sampel = [
            ['jenis' => 'Cyclo'], ['jenis' => 'Cyclo'], ['jenis' => 'Depo'],
            ['jenis' => 'Cyclo'], ['jenis' => 'Depo'],
        ];

        return (new NaiveBayesKategorik(1.0))->fit($sampel, [1, 1, 0, 0, 0]);
    }

    public function test_prior_dan_proporsi_terlambat(): void
    {
        $m = $this->model();

        $this->assertSame(5, $m->jumlahData());
        $this->assertEqualsWithDelta(0.4, $m->proporsiTerlambat(), 1e-12);
        $this->assertSame([0 => 3, 1 => 2], $m->jumlahPerKelas());
    }

    public function test_langkah_perhitungan_cyclo(): void
    {
        $d = $this->model()->jelaskan(['jenis' => 'Cyclo']);

        $this->assertEqualsWithDelta(0.75, $d['likelihood']['jenis'][1], 1e-12);
        $this->assertEqualsWithDelta(0.40, $d['likelihood']['jenis'][0], 1e-12);
        $this->assertEqualsWithDelta(0.30, $d['skor'][1], 1e-12);       // 0,4 x 0,75
        $this->assertEqualsWithDelta(0.24, $d['skor'][0], 1e-12);       // 0,6 x 0,40
        $this->assertEqualsWithDelta(0.30 / 0.54, $d['peluang'][1], 1e-12);
        $this->assertEqualsWithDelta(1.0, $d['peluang'][0] + $d['peluang'][1], 1e-12);
    }

    public function test_peluang_depo(): void
    {
        // skor terlambat 0,4 x 0,25 = 0,10 ; skor tepat 0,6 x 0,60 = 0,36
        $this->assertEqualsWithDelta(0.10 / 0.46, $this->model()->peluangTerlambat(['jenis' => 'Depo']), 1e-12);
    }

    public function test_nilai_baru_dihaluskan_dan_tidak_nol(): void
    {
        // Gestin belum pernah muncul: 1/(2+2)=0,25 dan 1/(3+2)=0,20 -> 0,10/(0,10+0,12)
        $p = $this->model()->peluangTerlambat(['jenis' => 'Gestin']);

        $this->assertEqualsWithDelta(0.10 / 0.22, $p, 1e-12);
        $this->assertGreaterThan(0.0, $p);
    }

    public function test_data_kosong_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new NaiveBayesKategorik())->fit([], []);
    }
}
