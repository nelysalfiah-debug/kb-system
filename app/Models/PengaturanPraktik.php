<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanPraktik extends Model
{
    protected $table = 'pengaturan_praktik';

    protected $fillable = ['nama_praktik', 'kode_faskes', 'alamat', 'kota'];
}
