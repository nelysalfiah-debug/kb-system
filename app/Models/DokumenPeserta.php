<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPeserta extends Model
{
    protected $table = 'dokumen_peserta';

    protected $fillable = ['peserta_id', 'jenis', 'file_path'];

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }
}
