<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metode_kb', function (Blueprint $table) {
            $table->id();
            // Kode 1-11 pada Kartu Status Peserta KB; kosong jika tidak ada di kartu (mis. suntik 2 bulan)
            $table->unsignedTinyInteger('kode_kartu')->nullable();
            $table->string('nama', 50)->unique();
            $table->string('kategori', 30);
            // Jarak ke kunjungan ulang (hari); kosong untuk metode tanpa jadwal tetap
            $table->unsignedInteger('interval_hari')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('efek_samping')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metode_kb');
    }
};
