<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kontrol', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta')->restrictOnDelete();
            // Kunjungan yang menghasilkan jadwal ini
            $table->foreignId('kunjungan_asal_id')->unique()->constrained('kunjungan')->cascadeOnDelete();
            // Kunjungan yang benar-benar memenuhi jadwal ini
            $table->foreignId('kunjungan_realisasi_id')->nullable()->constrained('kunjungan')->nullOnDelete();
            $table->date('tanggal_jadwal');
            $table->enum('status', ['menunggu', 'datang', 'terlambat', 'batal'])->default('menunggu');
            $table->dateTime('pengingat_dikirim')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_jadwal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kontrol');
    }
};
