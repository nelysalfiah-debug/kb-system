<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peserta', function (Blueprint $table) {
            $table->id();
            // Terisi hanya jika peserta punya akun aplikasi Android
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('kode_peserta', 20)->unique();
            $table->string('nik', 255)->nullable();            // dienkripsi lewat cast 'encrypted'
            $table->string('nama', 100);
            $table->string('nama_suami', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('alamat');
            $table->string('wilayah', 50)->nullable();
            $table->string('no_hp', 20)->nullable();
            // Kode sesuai Kartu Status Peserta KB
            $table->unsignedTinyInteger('pendidikan_istri')->nullable();   // 1-6
            $table->unsignedTinyInteger('pendidikan_suami')->nullable();   // 1-6
            $table->unsignedTinyInteger('pekerjaan_istri')->nullable();    // 1-10
            $table->unsignedTinyInteger('pekerjaan_suami')->nullable();    // 1-10
            $table->enum('asuransi', ['bpjs', 'lainnya', 'tidak'])->nullable();
            $table->unsignedTinyInteger('jumlah_anak_laki')->nullable();
            $table->unsignedTinyInteger('jumlah_anak_perempuan')->nullable();
            $table->unsignedTinyInteger('umur_anak_terakhir_tahun')->nullable();
            $table->unsignedTinyInteger('umur_anak_terakhir_bulan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta');
    }
};
