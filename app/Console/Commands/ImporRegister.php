<?php

namespace App\Console\Commands;

use App\Models\Kunjungan;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ImporRegister extends Command
{
    protected $signature = 'kb:impor-register
        {file=database/data/register_anonim.csv : Lokasi berkas CSV (relatif terhadap proyek, atau alamat lengkap)}
        {--bidan=bidan@kb.test : Email akun bidan yang dicatat sebagai pelayan}';

    protected $description = 'Impor register kunjungan KB (CSV tanpa identitas) ke database';

    public function handle(): int
    {
        $berkas = $this->argument('file');
        $path = file_exists($berkas) ? $berkas : base_path($berkas);

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $bidan = User::where('email', $this->option('bidan'))->where('role', User::ROLE_BIDAN)->first();

        if (! $bidan) {
            $this->error('Akun bidan dengan email "'.$this->option('bidan').'" tidak ditemukan. Jalankan php artisan db:seed dulu.');

            return self::FAILURE;
        }

        $baris = $this->bacaCsv($path);

        if ($baris === []) {
            $this->warn('Berkas kosong, tidak ada yang diimpor.');

            return self::SUCCESS;
        }

        // Urut kronologis agar jadwal kontrol sebelumnya tertutup dengan benar oleh kunjungan berikutnya.
        usort($baris, fn ($a, $b) => [$a['tanggal_kunjungan'], $a['kode_peserta']] <=> [$b['tanggal_kunjungan'], $b['kode_peserta']]);

        $metodeDikenal = MetodeKb::pluck('id', 'nama');
        $pesertaBaru = 0;
        $kunjunganBaru = 0;
        $dilewati = 0;

        DB::transaction(function () use ($baris, $bidan, $metodeDikenal, &$pesertaBaru, &$kunjunganBaru, &$dilewati) {
            foreach ($baris as $r) {
                $peserta = Peserta::firstOrCreate(
                    ['kode_peserta' => $r['kode_peserta']],
                    [
                        'nama' => ($r['nama'] ?? '') ?: 'Peserta '.$r['kode_peserta'],
                        'alamat' => ucwords($r['wilayah'] ?: 'lainnya'),
                        'wilayah' => $r['wilayah'] ?: null,
                    ]
                );

                // Ganti nama sementara dengan nama asli bila CSV memilikinya; nama yang sudah diisi tidak ditimpa.
                if (($r['nama'] ?? '') !== '' && $peserta->nama === 'Peserta '.$r['kode_peserta']) {
                    $peserta->update(['nama' => $r['nama']]);
                }

                if ($peserta->wasRecentlyCreated) {
                    $pesertaBaru++;
                }

                $tanggal = Carbon::parse($r['tanggal_kunjungan'])->toDateString();

                if (Kunjungan::where('peserta_id', $peserta->id)->whereDate('tanggal_kunjungan', $tanggal)->exists()) {
                    $dilewati++;

                    continue;
                }

                $metodeId = $r['metode'] !== '' ? ($metodeDikenal[$r['metode']] ?? null) : null;

                if ($r['metode'] !== '' && $metodeId === null) {
                    $this->warn("Metode \"{$r['metode']}\" tidak dikenal (peserta {$r['kode_peserta']}); kunjungan dicatat tanpa metode.");
                }

                Kunjungan::create([
                    'peserta_id' => $peserta->id,
                    'bidan_id' => $bidan->id,
                    'dicatat_oleh_id' => $bidan->id,
                    'metode_kb_id' => $metodeId,
                    'status_peserta' => 'ulangan',
                    'tanggal_kunjungan' => $tanggal,
                    'bb' => $r['bb'] !== '' ? (float) $r['bb'] : null,
                    'td_sistolik' => $r['sistolik'] !== '' ? (int) round((float) $r['sistolik']) : null,
                    'td_diastolik' => $r['diastolik'] !== '' ? (int) round((float) $r['diastolik']) : null,
                    'tanggal_kembali' => $r['tanggal_kembali'] !== '' ? Carbon::parse($r['tanggal_kembali'])->toDateString() : null,
                    'keterangan' => 'Diimpor dari register',
                ]);

                $kunjunganBaru++;
            }
        });

        $this->info("Selesai. Peserta baru: {$pesertaBaru}; kunjungan baru: {$kunjunganBaru}; dilewati (sudah ada): {$dilewati}.");

        return self::SUCCESS;
    }

    /** @return list<array<string,string>> */
    private function bacaCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $judul = fgetcsv($handle);
        $hasil = [];

        while (($kolom = fgetcsv($handle)) !== false) {
            if ($kolom === [null] || count($kolom) !== count($judul)) {
                continue;
            }

            $hasil[] = array_map(fn ($v) => trim((string) $v), array_combine($judul, $kolom));
        }

        fclose($handle);

        return $hasil;
    }
}
