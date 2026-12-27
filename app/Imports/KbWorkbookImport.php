<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KbWorkbookImport implements Import, WithMultipleSheets
{
    public DaftarPasienSheetImport $peserta;
    public DataKunjunganSheetImport $kunjungan;

    public function __construct()
    {
        $this->peserta = new DaftarPasienSheetImport();
        $this->kunjungan = new DataKunjunganSheetImport();
    }

    public function sheets(): array
    {
        return [
            'Data Kunjungan KB' => $this->kunjungan,
            'Daftar Pasien' => $this->peserta,
        ];
    }
}
