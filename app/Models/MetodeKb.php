<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodeKb extends Model
{
    protected $table = 'metode_kb';

    protected $fillable = [
        'kode_kartu', 'nama', 'kategori', 'interval_hari', 'deskripsi', 'efek_samping',
    ];

    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class);
    }
}
