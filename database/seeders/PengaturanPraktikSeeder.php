<?php

namespace Database\Seeders;

use App\Models\PengaturanPraktik;
use Illuminate\Database\Seeder;

class PengaturanPraktikSeeder extends Seeder
{
    public function run(): void
    {
        PengaturanPraktik::firstOrCreate(
            ['nama_praktik' => 'Praktik Bidan Eny'],
            ['kota' => 'Pangkalan Kerinci']
        );
    }
}
