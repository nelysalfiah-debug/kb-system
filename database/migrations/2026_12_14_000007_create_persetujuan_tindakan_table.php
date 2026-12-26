<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan_tindakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kunjungan_id')->unique()->constrained('kunjungan')->cascadeOnDelete();
            $table->string('penandatangan_nama', 100);
            $table->char('penandatangan_jk', 1);
            $table->unsignedTinyInteger('penandatangan_umur')->nullable();
            $table->string('penandatangan_alamat')->nullable();
            $table->string('penandatangan_hp', 20)->nullable();
            $table->enum('hubungan', ['diri_sendiri', 'orang_tua', 'suami', 'istri', 'anak']);
            $table->enum('keputusan', ['setuju', 'menolak']);
            $table->string('tindakan_medis');
            $table->date('tanggal');
            $table->string('file_tanda_tangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_tindakan');
    }
};
