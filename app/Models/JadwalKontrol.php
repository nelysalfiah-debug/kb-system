<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalKontrol extends Model
{
    protected $table = 'jadwal_kontrol';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DATANG = 'datang';
    public const STATUS_TERLAMBAT = 'terlambat';
    public const STATUS_BATAL = 'batal';

    protected $fillable = [
        'peserta_id', 'kunjungan_asal_id', 'kunjungan_realisasi_id',
        'tanggal_jadwal', 'status', 'pengingat_dikirim',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jadwal' => 'date',
            'pengingat_dikirim' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function kunjunganAsal(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_asal_id');
    }

    public function kunjunganRealisasi(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_realisasi_id');
    }
}
