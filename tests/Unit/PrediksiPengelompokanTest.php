<?php

namespace Tests\Unit;

use App\Services\PrediksiKeterlambatan;
use PHPUnit\Framework\TestCase;

class PrediksiPengelompokanTest extends TestCase
{
    public function test_kelompok_wilayah(): void
    {
        $this->assertSame('tanjung raya', PrediksiKeterlambatan::kelompokWilayah('Tanjung Raya'));
        $this->assertSame('tanjung raya', PrediksiKeterlambatan::kelompokWilayah('Tj. Raya'));
        $this->assertSame('batin lalang', PrediksiKeterlambatan::kelompokWilayah('Batin Lalang'));
        $this->assertSame('lainnya', PrediksiKeterlambatan::kelompokWilayah('Jembatan'));
        $this->assertSame('lainnya', PrediksiKeterlambatan::kelompokWilayah(''));
        $this->assertSame('lainnya', PrediksiKeterlambatan::kelompokWilayah(null));
    }

    public function test_kelompok_kunjungan_ke(): void
    {
        $this->assertSame('1', PrediksiKeterlambatan::binKunjungan(1));
        $this->assertSame('2', PrediksiKeterlambatan::binKunjungan(2));
        $this->assertSame('3+', PrediksiKeterlambatan::binKunjungan(3));
        $this->assertSame('3+', PrediksiKeterlambatan::binKunjungan(9));
    }

    public function test_kelompok_berat_badan(): void
    {
        $this->assertSame('kosong', PrediksiKeterlambatan::binBb(null));
        $this->assertSame('<=50', PrediksiKeterlambatan::binBb(50));
        $this->assertSame('51-60', PrediksiKeterlambatan::binBb(50.5));
        $this->assertSame('51-60', PrediksiKeterlambatan::binBb(60));
        $this->assertSame('>60', PrediksiKeterlambatan::binBb(60.1));
    }

    public function test_kelompok_tekanan_darah_atas(): void
    {
        $this->assertSame('kosong', PrediksiKeterlambatan::binTd(null));
        $this->assertSame('normal', PrediksiKeterlambatan::binTd(119));
        $this->assertSame('pra', PrediksiKeterlambatan::binTd(120));
        $this->assertSame('pra', PrediksiKeterlambatan::binTd(139));
        $this->assertSame('tinggi', PrediksiKeterlambatan::binTd(140));
    }
}
