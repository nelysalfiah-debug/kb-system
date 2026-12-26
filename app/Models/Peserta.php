<?php

namespace App\Models;

use App\Models\Concerns\MencatatLog;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Peserta extends Model
{
    use MencatatLog, SoftDeletes;

    protected $table = 'peserta';

    protected $fillable = [
        'user_id', 'kode_peserta', 'nik', 'nama', 'nama_suami', 'tanggal_lahir',
        'alamat', 'wilayah', 'no_hp',
        'pendidikan_istri', 'pendidikan_suami', 'pekerjaan_istri', 'pekerjaan_suami',
        'asuransi', 'jumlah_anak_laki', 'jumlah_anak_perempuan',
        'umur_anak_terakhir_tahun', 'umur_anak_terakhir_bulan',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',        // data pribadi: disimpan terenkripsi
            'tanggal_lahir' => 'date',
        ];
    }

    /** Umur (tahun) dihitung dari tanggal lahir; null jika tanggal lahir kosong. */
    protected function umur(): Attribute
    {
        return Attribute::get(fn () => $this->tanggal_lahir?->age);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class)->orderBy('tanggal_kunjungan');
    }

    public function jadwalKontrol(): HasMany
    {
        return $this->hasMany(JadwalKontrol::class)->orderBy('tanggal_jadwal');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPeserta::class);
    }
}
