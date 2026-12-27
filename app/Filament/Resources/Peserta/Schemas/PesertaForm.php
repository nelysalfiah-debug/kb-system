<?php

namespace App\Filament\Resources\Peserta\Schemas;

use App\Models\Peserta;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PesertaForm
{
    public const PENDIDIKAN = [
        1 => 'Tidak sekolah',
        2 => 'Tidak tamat SD',
        3 => 'Tamat SD',
        4 => 'Tamat SLTP',
        5 => 'Tamat SLTA',
        6 => 'Tamat perguruan tinggi',
    ];

    public const PEKERJAAN = [
        1 => 'Tidak bekerja',
        2 => 'Petani',
        3 => 'Nelayan',
        4 => 'Pedagang',
        5 => 'Pejabat negara',
        6 => 'PNS/TNI/POLRI',
        7 => 'Pegawai swasta',
        8 => 'Wiraswasta',
        9 => 'Pensiunan',
        10 => 'Pekerja lepas',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('kode_peserta')
                        ->label('Kode peserta')
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true)
                        ->default(function () {
                            $nomorTerakhir = Peserta::withTrashed()
                                ->pluck('kode_peserta')
                                ->map(function ($kode) {
                                    return preg_match('/^KB-(\d+)$/', $kode, $matches)
                                        ? (int) $matches[1]
                                        : 0;
                                })
                                ->max() ?? 0;

                            return 'KB-' . str_pad(
                                (string) ($nomorTerakhir + 1),
                                3,
                                '0',
                                STR_PAD_LEFT
                            );
                        }),

                    TextInput::make('nama')->label('Nama peserta')->required()->maxLength(100),
                    TextInput::make('nama_suami')->label('Nama suami')->maxLength(100),
                    TextInput::make('nik')
                        ->label('NIK')
                        ->numeric()
                        ->length(16)
                        ->helperText('Boleh dikosongkan. Disimpan terenkripsi.'),
                    DatePicker::make('tanggal_lahir')->label('Tanggal lahir')->maxDate(now()),
                    TextInput::make('no_hp')->label('No. HP')->tel()->maxLength(20),
                    TextInput::make('alamat')->label('Alamat')->required()->maxLength(255),
                    TextInput::make('wilayah')
                        ->label('Wilayah')
                        ->datalist(['Tanjung Raya', 'Batin Lalang'])
                        ->maxLength(50)
                        ->helperText('Dipakai untuk laporan dan analisis.'),
                ]),

            Section::make('Data sosial (sesuai Kartu Status Peserta KB)')
                ->columnSpanFull()
                ->columns(2)
                ->collapsible()
                ->schema([
                    Select::make('pendidikan_istri')->label('Pendidikan istri')->options(self::PENDIDIKAN),
                    Select::make('pendidikan_suami')->label('Pendidikan suami')->options(self::PENDIDIKAN),
                    Select::make('pekerjaan_istri')->label('Pekerjaan istri')->options(self::PEKERJAAN),
                    Select::make('pekerjaan_suami')->label('Pekerjaan suami')->options(self::PEKERJAAN),
                    Select::make('asuransi')->label('Penggunaan asuransi')->options([
                        'bpjs' => 'BPJS Kesehatan',
                        'lainnya' => 'Lainnya',
                        'tidak' => 'Tidak ada',
                    ]),
                    TextInput::make('jumlah_anak_laki')->label('Jumlah anak laki-laki')->numeric()->minValue(0)->maxValue(30),
                    TextInput::make('jumlah_anak_perempuan')->label('Jumlah anak perempuan')->numeric()->minValue(0)->maxValue(30),
                    TextInput::make('umur_anak_terakhir_tahun')->label('Umur anak terakhir (tahun)')->numeric()->minValue(0)->maxValue(60),
                    TextInput::make('umur_anak_terakhir_bulan')->label('Umur anak terakhir (bulan)')->numeric()->minValue(0)->maxValue(11),
                ]),

            Section::make('Akun aplikasi Android')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->schema([
                    Select::make('user_id')
                        ->label('Akun pasien')
                        ->relationship('user', 'name', fn (Builder $query) => $query->where('role', 'pasien'))
                        ->searchable()
                        ->preload()
                        ->unique(ignoreRecord: true)
                        ->helperText('Hubungkan jika peserta memakai aplikasi Android. Akun dibuat oleh admin di menu Pengguna.'),
                ]),
        ]);
    }
}
