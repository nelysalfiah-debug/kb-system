<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penapisan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kunjungan_id')->unique()->constrained('kunjungan')->cascadeOnDelete();
            $table->boolean('hamil')->nullable();
            $table->unsignedTinyInteger('gravida')->nullable();
            $table->unsignedTinyInteger('partus')->nullable();
            $table->unsignedTinyInteger('abortus')->nullable();
            $table->boolean('menyusui')->nullable();
            $table->boolean('sakit_kuning')->nullable();
            $table->boolean('perdarahan_tanpa_sebab')->nullable();
            $table->boolean('keputihan_lama')->nullable();
            $table->boolean('tumor')->nullable();
            $table->enum('keadaan_umum', ['baik', 'sedang', 'kurang'])->nullable();
            $table->enum('posisi_rahim', ['retrofleksi', 'antefleksi'])->nullable();
            // Khusus sebelum pemasangan IUD
            $table->boolean('tanda_radang')->nullable();
            $table->boolean('tumor_ginekologi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penapisan');
    }
};
