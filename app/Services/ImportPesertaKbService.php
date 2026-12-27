<?php

namespace App\Services;

use App\Imports\KbWorkbookImport;
use App\Models\JadwalKontrol;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use App\Observers\KunjunganObserver;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;

class ImportPesertaKbService
{
    /**
     * Membaca Excel dan memeriksa data tanpa mengubah database.
     */
    public function preview(string $path): array
    {
        $plan = $this->preparePlan($path);

        return $plan['hasil'];
    }

    /**
     * Menyimpan data setelah pemeriksaan dinyatakan aman.
     */
    public function import(string $path): array
    {
        return DB::transaction(function () use ($path) {
            $plan = $this->preparePlan($path);
            $hasil = $plan['hasil'];

            if ($hasil['perlu_diperiksa'] > 0) {
                throw new RuntimeException(
                    'Impor dibatalkan. Ada ' .
                    $hasil['perlu_diperiksa'] .
                    ' data yang perlu diperiksa. Jalankan preview dan perbaiki Excel terlebih dahulu.'
                );
            }

            $bidanId = User::where('role', 'bidan')->value('id');

            if (!$bidanId) {
                throw new RuntimeException('Akun bidan tidak ditemukan.');
            }

            // ID peserta yang sudah ada tetap dipertahankan.
            $pesertaIds = $plan['peserta_ids'];

            // Tambahkan peserta yang belum ada.
            foreach ($plan['peserta_baru'] as $item) {
                $peserta = Peserta::withoutEvents(fn () => Peserta::create(
                    $item['data']
                ));

                $pesertaIds[$item['kode']] = $peserta->id;
            }

            // Masukkan kunjungan lama tanpa menjalankan observer.
            foreach ($plan['kunjungan_baru'] as $item) {
                $pesertaId = $pesertaIds[$item['kode']] ?? null;

                if (!$pesertaId) {
                    throw new RuntimeException(
                        'Peserta tidak ditemukan untuk kode ' . $item['kode']
                    );
                }

                DB::table('kunjungan')->insert([
                    'peserta_id' => $pesertaId,
                    'bidan_id' => $bidanId,
                    'dicatat_oleh_id' => null,
                    'metode_kb_id' => $item['metode_kb_id'],
                    'status_peserta' => 'ulangan',
                    'tanggal_kunjungan' => $item['tanggal_kunjungan'],
                    'bb' => $item['bb'],
                    'td_sistolik' => $item['td_sistolik'],
                    'td_diastolik' => $item['td_diastolik'],
                    'keterangan' => $item['keterangan'],
                    'tanggal_kembali' => $item['tanggal_kembali'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Bangun jadwal hanya untuk peserta yang berasal dari workbook.
            $jadwalHasil = $this->buildSchedules(
                array_values(array_unique($pesertaIds))
            );

            $hasil['jadwal_dibuat'] = $jadwalHasil['dibuat'];
            $hasil['jadwal_diperbarui'] = $jadwalHasil['diperbarui'];

            return $hasil;
        });
    }

    /**
     * Membaca workbook dan menyiapkan rencana impor.
     * Method ini hanya membaca database, tidak menyimpan perubahan.
     */
    private function preparePlan(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('File Excel tidak ditemukan.');
        }

        $workbook = new KbWorkbookImport();

        Excel::import($workbook, $path);

        $pesertaRows = $this->getRows($workbook->peserta->rows);
        $kunjunganRows = $this->getRows($workbook->kunjungan->rows);

        $hasil = [
            'peserta_baru' => 0,
            'peserta_dipertahankan' => 0,
            'kunjungan_baru' => 0,
            'kunjungan_duplikat' => 0,
            'perlu_diperiksa' => 0,
            'masalah' => [],
        ];

        $bidanId = User::where('role', 'bidan')->value('id');

        if (!$bidanId) {
            throw new RuntimeException('Akun bidan tidak ditemukan.');
        }

        $metodeMap = MetodeKb::query()
            ->get(['id', 'nama'])
            ->mapWithKeys(fn ($item) => [
                mb_strtolower(trim($item->nama)) => $item->id,
            ])
            ->all();

        $pesertaIds = [];
        $pesertaBaru = [];
        $pesertaTersedia = [];
        $kodeDitemukan = [];

        // Periksa daftar peserta.
        foreach ($pesertaRows as $index => $row) {
            $kode = $this->stringValue($row[0] ?? null);

            // Lewati baris kosong, judul, dan ringkasan.
            if (!$kode || !preg_match('/^KB-\d+$/i', $kode)) {
                continue;
            }

            $kode = strtoupper($kode);

            if (isset($kodeDitemukan[$kode])) {
                $this->addProblem(
                    $hasil,
                    "Kode peserta {$kode} muncul lebih dari sekali di daftar peserta."
                );
                continue;
            }

            $kodeDitemukan[$kode] = true;

            $existing = Peserta::withTrashed()
                ->where('kode_peserta', $kode)
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $this->addProblem(
                        $hasil,
                        "Peserta {$kode} sudah ada tetapi berstatus terhapus."
                    );
                    continue;
                }

                $pesertaIds[$kode] = $existing->id;
                $pesertaTersedia[$kode] = true;
                $hasil['peserta_dipertahankan']++;

                continue;
            }

            $nama = $this->stringValue($row[1] ?? null);
            $alamat = $this->stringValue($row[5] ?? null);

            if (!$nama || !$alamat) {
                $this->addProblem(
                    $hasil,
                    "Nama atau alamat peserta {$kode} belum lengkap."
                );
                continue;
            }

            $pesertaBaru[] = [
                'kode' => $kode,
                'data' => [
                    'kode_peserta' => $kode,
                    'nama' => $nama,
                    'nama_suami' => $this->stringValue($row[2] ?? null),
                    'tanggal_lahir' => $this->birthDate($row[3] ?? null),
                    'nik' => $this->stringValue($row[4] ?? null),
                    'alamat' => $alamat,
                ],
            ];

            $pesertaTersedia[$kode] = true;
            $hasil['peserta_baru']++;
        }

        // Urutkan kunjungan berdasarkan tanggal.
        usort($kunjunganRows, function ($a, $b) {
            return strcmp(
                $this->dateValue($a[2] ?? null) ?? '',
                $this->dateValue($b[2] ?? null) ?? ''
            );
        });

        $kunjunganBaru = [];
        $kunjunganWorkbook = [];

        foreach ($kunjunganRows as $index => $row) {
            $kode = $this->stringValue($row[1] ?? null);
            $kode = $kode ? strtoupper($kode) : null;
            $tanggal = $this->dateValue($row[2] ?? null);

            if (!$kode || !isset($pesertaTersedia[$kode])) {
                $this->addProblem(
                    $hasil,
                    'Baris kunjungan ' . ($index + 4) .
                    ' memiliki kode peserta yang tidak ditemukan atau tidak valid.'
                );
                continue;
            }

            if (!$tanggal) {
                $this->addProblem(
                    $hasil,
                    "Tanggal kunjungan peserta {$kode} tidak valid."
                );
                continue;
            }

            $namaMetode = $this->stringValue($row[10] ?? null);
            $metodeId = null;

            if ($namaMetode !== null) {
                $key = mb_strtolower(trim($namaMetode));

                if (!isset($metodeMap[$key])) {
                    $this->addProblem(
                        $hasil,
                        "Metode KB '{$namaMetode}' untuk peserta {$kode} tidak ditemukan."
                    );
                    continue;
                }

                $metodeId = (int) $metodeMap[$key];
            }

            // Satu peserta tidak boleh memiliki dua baris impor
            // dengan tanggal kunjungan yang sama tanpa pemeriksaan manual.
            $visitKey = $kode . '|' . $tanggal;

            if (isset($kunjunganWorkbook[$visitKey])) {
                $this->addProblem(
                    $hasil,
                    "Ada lebih dari satu kunjungan peserta {$kode} pada {$tanggal}."
                );
                continue;
            }

            $kunjunganWorkbook[$visitKey] = true;

            $pesertaId = $pesertaIds[$kode] ?? null;

            // Peserta baru belum memiliki ID sebelum proses impor.
            if ($pesertaId) {
                $existing = DB::table('kunjungan')
                    ->where('peserta_id', $pesertaId)
                    ->whereDate('tanggal_kunjungan', $tanggal)
                    ->first();

                if ($existing) {
                    if ($existing->deleted_at !== null) {
                        $this->addProblem(
                            $hasil,
                            "Kunjungan peserta {$kode} tanggal {$tanggal} sudah ada tetapi terhapus."
                        );
                        continue;
                    }

                    $existingMethod = $existing->metode_kb_id === null
                        ? null
                        : (int) $existing->metode_kb_id;

                    if ($existingMethod === $metodeId) {
                        $hasil['kunjungan_duplikat']++;
                    } else {
                        $this->addProblem(
                            $hasil,
                            "Kunjungan peserta {$kode} tanggal {$tanggal} memiliki metode berbeda dari database."
                        );
                    }

                    continue;
                }
            }

            $bb = is_numeric($row[8] ?? null)
                ? (float) $row[8]
                : null;

            $sistolik = null;
            $diastolik = null;

            $td = $this->stringValue($row[9] ?? null);

            if ($td && preg_match(
                '/^(\d{2,3})\s*\/\s*(\d{2,3})$/',
                $td,
                $match
            )) {
                $sistolik = (int) $match[1];
                $diastolik = (int) $match[2];
            }

            $kunjunganBaru[] = [
                'kode' => $kode,
                'tanggal_kunjungan' => $tanggal,
                'metode_kb_id' => $metodeId,
                'bb' => $bb,
                'td_sistolik' => $sistolik,
                'td_diastolik' => $diastolik,
                'tanggal_kembali' => $this->dateValue($row[11] ?? null),
                'keterangan' => $this->stringValue($row[12] ?? null),
            ];

            $hasil['kunjungan_baru']++;
        }

        return [
            'hasil' => $hasil,
            'peserta_ids' => $pesertaIds,
            'peserta_baru' => $pesertaBaru,
            'kunjungan_baru' => $kunjunganBaru,
        ];
    }

    private function addProblem(array &$hasil, string $message): void
    {
        $hasil['perlu_diperiksa']++;

        // Batasi daftar pesan agar hasil preview tetap ringkas.
        if (count($hasil['masalah']) < 20) {
            $hasil['masalah'][] = $message;
        }
    }

    private function getRows($rows): array
    {
        return $rows
            ->slice(3)
            ->map(fn ($row) => array_values($row->toArray()))
            ->filter(fn ($row) => count(array_filter(
                $row,
                fn ($value) => $value !== null && $value !== ''
            )) > 0)
            ->values()
            ->all();
    }

    private function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function dateValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($value instanceof DateTimeInterface) {
                return Carbon::parse($value)->toDateString();
            }

            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)
                    ->format('Y-m-d');
            }

            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function birthDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::parse($value)->toDateString();
        }

        if (is_numeric($value) && $value > 1000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)
                    ->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $value = $this->stringValue($value);

        if (!$value || !preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!d/m/Y', $value)
                ->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Membuat jadwal yang belum ada dan memperbarui jadwal menunggu
     * jika ditemukan kunjungan berikutnya.
     *
     * Jadwal dengan status selain "menunggu" tidak ditimpa.
     */
    private function buildSchedules(array $pesertaIds): array
    {
        $hasil = [
            'dibuat' => 0,
            'diperbarui' => 0,
        ];

        if (!$pesertaIds) {
            return $hasil;
        }

        $visits = DB::table('kunjungan')
            ->whereIn('peserta_id', $pesertaIds)
            ->whereNull('deleted_at')
            ->orderBy('peserta_id')
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id')
            ->get();

        foreach ($visits->groupBy('peserta_id') as $participantVisits) {
            $participantVisits = $participantVisits->values();

            foreach ($participantVisits as $index => $visit) {
                if (!$visit->tanggal_kembali) {
                    continue;
                }

                $nextVisit = $participantVisits
                    ->slice($index + 1)
                    ->first(fn ($next) =>
                        $next->tanggal_kunjungan > $visit->tanggal_kunjungan
                    );

                $existingSchedule = DB::table('jadwal_kontrol')
                    ->where('kunjungan_asal_id', $visit->id)
                    ->first();

                if ($existingSchedule) {
                    // Hanya jadwal yang masih menunggu dan belum
                    // memiliki kunjungan realisasi yang boleh diperbarui.
                    if (
                        $existingSchedule->status !== JadwalKontrol::STATUS_MENUNGGU ||
                        $existingSchedule->kunjungan_realisasi_id !== null ||
                        !$nextVisit
                    ) {
                        continue;
                    }

                    $batas = Carbon::parse($existingSchedule->tanggal_jadwal)
                        ->addDays(KunjunganObserver::TOLERANSI_HARI);

                    $terlambat = Carbon::parse($nextVisit->tanggal_kunjungan)
                        ->startOfDay()
                        ->gt($batas->startOfDay());

                    DB::table('jadwal_kontrol')
                        ->where('id', $existingSchedule->id)
                        ->update([
                            'status' => $terlambat
                                ? JadwalKontrol::STATUS_TERLAMBAT
                                : JadwalKontrol::STATUS_DATANG,
                            'kunjungan_realisasi_id' => $nextVisit->id,
                            'updated_at' => now(),
                        ]);

                    $hasil['diperbarui']++;

                    continue;
                }

                $status = JadwalKontrol::STATUS_MENUNGGU;
                $realisasiId = null;

                if ($nextVisit) {
                    $batas = Carbon::parse($visit->tanggal_kembali)
                        ->addDays(KunjunganObserver::TOLERANSI_HARI);

                    $terlambat = Carbon::parse($nextVisit->tanggal_kunjungan)
                        ->startOfDay()
                        ->gt($batas->startOfDay());

                    $status = $terlambat
                        ? JadwalKontrol::STATUS_TERLAMBAT
                        : JadwalKontrol::STATUS_DATANG;

                    $realisasiId = $nextVisit->id;
                }

                DB::table('jadwal_kontrol')->insert([
                    'peserta_id' => $visit->peserta_id,
                    'kunjungan_asal_id' => $visit->id,
                    'kunjungan_realisasi_id' => $realisasiId,
                    'tanggal_jadwal' => $visit->tanggal_kembali,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $hasil['dibuat']++;
            }
        }

        return $hasil;
    }
}