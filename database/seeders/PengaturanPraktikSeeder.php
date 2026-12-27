<?php

namespace Database\Seeders;

use App\Models\PengaturanPraktik;
use Illuminate\Database\Seeder;

class PengaturanPraktikSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya diisi jika belum ada, agar isian dari panel tidak tergandakan.
        if (! PengaturanPraktik::exists()) {
            PengaturanPraktik::create(['nama_praktik' => 'Praktik Bidan Eni', 'kota' => 'Pangkalan Kerinci']);
        }
    }
}
