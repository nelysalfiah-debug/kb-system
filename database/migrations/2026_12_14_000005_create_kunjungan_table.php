<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunjungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('peserta')->restrictOnDelete();
            $table->foreignId('bidan_id')->constrained('users')->restrictOnDelete();
            // Pengguna (admin/bidan) yang mengisi BB dan tekanan darah
            $table->foreignId('dicatat_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('metode_kb_id')->nullable()->constrained('metode_kb')->nullOnDelete();
            $table->foreignId('metode_sebelumnya_id')->nullable()->constrained('metode_kb')->nullOnDelete();
            $table->enum('status_peserta', ['baru', 'ganti_cara', 'ulangan'])->default('ulangan');
            $table->date('tanggal_kunjungan');
            $table->date('tanggal_haid_terakhir')->nullable();
            $table->decimal('bb', 5, 1)->nullable();
            $table->unsignedSmallInteger('td_sistolik')->nullable();
            $table->unsignedSmallInteger('td_diastolik')->nullable();
            $table->text('keluhan')->nullable();
            $table->text('pemeriksaan_tindakan')->nullable();
            $table->boolean('komplikasi_berat')->nullable();
            $table->boolean('kegagalan')->nullable();
            $table->date('tanggal_kembali')->nullable();
            $table->date('tanggal_dicabut')->nullable();   // khusus implan dan IUD
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'tanggal_kunjungan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunjungan');
    }
};
