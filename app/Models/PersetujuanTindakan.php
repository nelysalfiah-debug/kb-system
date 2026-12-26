<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanTindakan extends Model
{
    protected $table = 'persetujuan_tindakan';

    protected $fillable = [
        'kunjungan_id', 'penandatangan_nama', 'penandatangan_jk', 'penandatangan_umur',
        'penandatangan_alamat', 'penandatangan_hp', 'hubungan', 'keputusan',
        'tindakan_medis', 'tanggal', 'file_tanda_tangan',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class);
    }
}
