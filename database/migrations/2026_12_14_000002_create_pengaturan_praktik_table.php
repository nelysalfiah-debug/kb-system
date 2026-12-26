<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_praktik', function (Blueprint $table) {
            $table->id();
            $table->string('nama_praktik', 100);
            $table->string('kode_faskes', 30)->nullable();
            $table->string('alamat')->nullable();
            $table->string('kota', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_praktik');
    }
};
