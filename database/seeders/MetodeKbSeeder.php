<?php

namespace Database\Seeders;

use App\Models\MetodeKb;
use Illuminate\Database\Seeder;

class MetodeKbSeeder extends Seeder
{
    /**
     * Interval suntik diambil dari buku register Praktik Bidan Eny
     * (rata-rata jarak tanggal kembali: Cyclo 29, Gestin 58, Depo 86 hari).
     * Sesuaikan dengan kebiasaan bidan. Interval Pil, Implant, dan IUD sengaja
     * dikosongkan karena tidak punya jadwal ulang tetap di buku register.
     * Isi deskripsi dan efek samping bersama bidan sebelum dipakai di Android.
     */
    public function run(): void
    {
        $data = [
            ['nama' => 'Cyclo',   'kode_kartu' => 1,    'kategori' => 'Suntik',  'interval_hari' => 29,   'deskripsi' => 'Suntik KB setiap 1 bulan.'],
            ['nama' => 'Gestin',  'kode_kartu' => null, 'kategori' => 'Suntik',  'interval_hari' => 58,   'deskripsi' => 'Suntik KB setiap 2 bulan.'],
            ['nama' => 'Depo',    'kode_kartu' => 3,    'kategori' => 'Suntik',  'interval_hari' => 86,   'deskripsi' => 'Suntik KB setiap 3 bulan.'],
            ['nama' => 'Pil KB',  'kode_kartu' => null, 'kategori' => 'Pil',     'interval_hari' => null, 'deskripsi' => 'Pil KB diminum setiap hari.'],
            ['nama' => 'Implant', 'kode_kartu' => null, 'kategori' => 'Implan',  'interval_hari' => null, 'deskripsi' => 'Alat KB yang dipasang di bawah kulit lengan.'],
            ['nama' => 'IUD',     'kode_kartu' => 9,    'kategori' => 'IUD',     'interval_hari' => null, 'deskripsi' => 'Alat KB yang dipasang di dalam rahim.'],
        ];

        foreach ($data as $row) {
            MetodeKb::updateOrCreate(['nama' => $row['nama']], $row);
        }
    }
}
