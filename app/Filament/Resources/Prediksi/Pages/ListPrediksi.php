<?php

namespace App\Filament\Resources\Prediksi\Pages;

use App\Filament\Resources\Prediksi\PrediksiResource;
use App\Services\PrediksiKeterlambatan;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListPrediksi extends ListRecords
{
    protected static string $resource = PrediksiResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $r = PrediksiKeterlambatan::instance()->ringkasan();

        if (! $r['tersedia']) {
            return 'Data latih belum cukup (sekarang '.$r['jumlah'].' jadwal selesai; minimal '
                .PrediksiKeterlambatan::MIN_DATA.' dan tiap kelas minimal '.PrediksiKeterlambatan::MIN_PER_KELAS
                .'). Impor register dengan perintah kb:impor-register atau tunggu data bertambah.';
        }

        return 'Naive Bayes dilatih dari '.$r['jumlah'].' jadwal yang sudah selesai ('.$r['terlambat'].' terlambat, '
            .$r['tepat'].' tepat waktu). Peserta ditandai berisiko bila peluang terlambatnya di atas '
            .number_format($r['ambang'] * 100, 1, ',', '.').'% (proporsi terlambat di data latih). '
            .'Hasil hanya saran awal untuk menentukan siapa yang perlu dihubungi lebih dulu, bukan keputusan klinis.';
    }
}
