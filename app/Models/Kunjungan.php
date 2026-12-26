<?php

namespace App\Models;

use App\Models\Concerns\MencatatLog;
use App\Observers\KunjunganObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([KunjunganObserver::class])]
class Kunjungan extends Model
{
    use MencatatLog, SoftDeletes;

    protected $table = 'kunjungan';

    protected $fillable = [
        'peserta_id', 'bidan_id', 'dicatat_oleh_id', 'metode_kb_id', 'metode_sebelumnya_id',
        'status_peserta', 'tanggal_kunjungan', 'tanggal_haid_terakhir',
        'bb', 'td_sistolik', 'td_diastolik', 'keluhan', 'pemeriksaan_tindakan',
        'komplikasi_berat', 'kegagalan', 'tanggal_kembali', 'tanggal_dicabut', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kunjungan' => 'date',
            'tanggal_haid_terakhir' => 'date',
            'tanggal_kembali' => 'date',
            'tanggal_dicabut' => 'date',
            'bb' => 'decimal:1',
            'komplikasi_berat' => 'boolean',
            'kegagalan' => 'boolean',
        ];
    }

    /** Tekanan darah dalam format "120/80"; null jika belum diukur. */
    protected function tekananDarah(): Attribute
    {
        return Attribute::get(function () {
            if ($this->td_sistolik === null || $this->td_diastolik === null) {
                return null;
            }

            return $this->td_sistolik.'/'.$this->td_diastolik;
        });
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function bidan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bidan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_id');
    }

    public function metode(): BelongsTo
    {
        return $this->belongsTo(MetodeKb::class, 'metode_kb_id');
    }

    public function metodeSebelumnya(): BelongsTo
    {
        return $this->belongsTo(MetodeKb::class, 'metode_sebelumnya_id');
    }

    public function penapisan(): HasOne
    {
        return $this->hasOne(Penapisan::class);
    }

    public function persetujuanTindakan(): HasOne
    {
        return $this->hasOne(PersetujuanTindakan::class);
    }

    /** Jadwal kontrol yang dihasilkan oleh kunjungan ini. */
    public function jadwalBerikutnya(): HasOne
    {
        return $this->hasOne(JadwalKontrol::class, 'kunjungan_asal_id');
    }

    /** Jadwal kontrol sebelumnya yang dipenuhi oleh kunjungan ini. */
    public function jadwalDipenuhi(): HasOne
    {
        return $this->hasOne(JadwalKontrol::class, 'kunjungan_realisasi_id');
    }
}
