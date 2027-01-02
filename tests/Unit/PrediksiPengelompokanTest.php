<?php

namespace Tests\Unit;

use App\Services\PrediksiKeterlambatan;
use PHPUnit\Framework\TestCase;

class PrediksiPengelompokanTest extends TestCase
{
    public function test_kelompok_kunjungan_ke(): void
    {
        $this->assertSame('1', PrediksiKeterlambatan::binKunjungan(1));
        $this->assertSame('2', PrediksiKeterlambatan::binKunjungan(2));
        $this->assertSame('3+', PrediksiKeterlambatan::binKunjungan(3));
        $this->assertSame('3+', PrediksiKeterlambatan::binKunjungan(10));
    }
}