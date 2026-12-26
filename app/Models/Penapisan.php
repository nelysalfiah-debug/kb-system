<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penapisan extends Model
{
    protected $table = 'penapisan';

    protected $fillable = [
        'kunjungan_id', 'hamil', 'gravida', 'partus', 'abortus', 'menyusui',
        'sakit_kuning', 'perdarahan_tanpa_sebab', 'keputihan_lama', 'tumor',
        'keadaan_umum', 'posisi_rahim', 'tanda_radang', 'tumor_ginekologi',
    ];

    protected function casts(): array
    {
        return [
            'hamil' => 'boolean',
            'menyusui' => 'boolean',
            'sakit_kuning' => 'boolean',
            'perdarahan_tanpa_sebab' => 'boolean',
            'keputihan_lama' => 'boolean',
            'tumor' => 'boolean',
            'tanda_radang' => 'boolean',
            'tumor_ginekologi' => 'boolean',
        ];
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class);
    }
}
