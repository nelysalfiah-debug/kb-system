<?php

namespace App\Filament\Resources\Kunjungan\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class KunjunganForm
{
    /** Bagian klinis (pelayanan, penapisan, persetujuan) hanya dapat diubah oleh bidan. */
    protected static function bukanBidan(): bool
    {
        return ! (auth()->user()?->isBidan() ?? false);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data kunjungan')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('peserta_id')
                        ->label('Peserta')
                        ->relationship('peserta', 'nama')
                        ->searchable()
                        ->preload()
                        ->required(),
                    DatePicker::make('tanggal_kunjungan')
                        ->label('Tanggal kunjungan')
                        ->default(now())
                        ->required(),
                    Select::make('status_peserta')
                        ->label('Status peserta')
                        ->options([
                            'baru' => 'Peserta KB baru',
                            'ganti_cara' => 'Peserta KB ganti cara',
                            'ulangan' => 'Peserta KB ulangan',
                        ])
                        ->default('ulangan')
                        ->required(),
                    Select::make('bidan_id')
                        ->label('Bidan yang melayani')
                        ->relationship('bidan', 'name', fn (Builder $query) => $query->where('role', User::ROLE_BIDAN))
                        ->default(fn () => auth()->user()?->isBidan()
                            ? auth()->id()
                            : User::where('role', User::ROLE_BIDAN)->value('id'))
                        ->required(),
                    Select::make('metode_kb_id')
                        ->label('Metode KB dipilih')
                        ->relationship('metode', 'nama')
                        ->searchable()
                        ->preload()
                        ->helperText('Untuk suntik, tanggal kembali dihitung otomatis jika dikosongkan.'),
                    Select::make('metode_sebelumnya_id')
                        ->label('Metode KB terakhir sebelumnya')
                        ->relationship('metodeSebelumnya', 'nama')
                        ->searchable()
                        ->preload(),
                    Hidden::make('dicatat_oleh_id')->default(fn () => auth()->id()),
                ]),
            Section::make('Pengukuran awal')
                ->columnSpanFull()
                ->description('Dapat diisi oleh asisten atau bidan.')
                ->columns(3)
                ->schema([
                    TextInput::make('bb')->label('Berat badan')->numeric()->step(0.1)->minValue(20)->maxValue(200)->suffix('kg'),
                    TextInput::make('td_sistolik')->label('Tekanan darah atas')->numeric()->minValue(50)->maxValue(260)->suffix('mmHg'),
                    TextInput::make('td_diastolik')->label('Tekanan darah bawah')->numeric()->minValue(30)->maxValue(160)->suffix('mmHg'),
                ]),
            Section::make('Pelayanan')
                ->columnSpanFull()
                ->description('Diisi oleh bidan.')
                ->columns(2)
                ->disabled(fn () => static::bukanBidan())
                ->schema([
                    DatePicker::make('tanggal_haid_terakhir')->label('Tanggal haid terakhir'),
                    DatePicker::make('tanggal_kembali')
                        ->label('Tanggal kunjungan ulang')
                        ->helperText('Kosongkan untuk dihitung otomatis dari metode KB.'),
                    DatePicker::make('tanggal_dicabut')->label('Tanggal dicabut (implan/IUD)'),
                    Textarea::make('keluhan')->label('Keluhan')->rows(2),
                    Textarea::make('pemeriksaan_tindakan')->label('Pemeriksaan dan tindakan')->rows(2),
                    Toggle::make('komplikasi_berat')->label('Komplikasi berat'),
                    Toggle::make('kegagalan')->label('Kegagalan (hamil saat memakai kontrasepsi)'),
                    Textarea::make('keterangan')->label('Keterangan')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Penapisan')
                ->columnSpanFull()
                ->description('Skrining sebelum menentukan metode. Diisi oleh bidan.')
                ->relationship('penapisan')
                ->columns(3)
                ->collapsible()
                ->collapsed()
                ->disabled(fn () => static::bukanBidan())
                ->schema([
                    Toggle::make('hamil')->label('Hamil / diduga hamil'),
                    Toggle::make('menyusui')->label('Menyusui'),
                    Toggle::make('tumor')->label('Tumor (payudara, rahim, indung telur)'),
                    Toggle::make('sakit_kuning')->label('Riwayat sakit kuning'),
                    Toggle::make('perdarahan_tanpa_sebab')->label('Perdarahan vagina tidak diketahui sebabnya'),
                    Toggle::make('keputihan_lama')->label('Keputihan yang lama'),
                    TextInput::make('gravida')->label('Gravida')->numeric()->minValue(0)->maxValue(30),
                    TextInput::make('partus')->label('Partus')->numeric()->minValue(0)->maxValue(30),
                    TextInput::make('abortus')->label('Abortus')->numeric()->minValue(0)->maxValue(30),
                    Select::make('keadaan_umum')->label('Keadaan umum')->options([
                        'baik' => 'Baik', 'sedang' => 'Sedang', 'kurang' => 'Kurang',
                    ]),
                    Select::make('posisi_rahim')->label('Posisi rahim')->options([
                        'retrofleksi' => 'Retrofleksi', 'antefleksi' => 'Antefleksi',
                    ]),
                    Toggle::make('tanda_radang')->label('Tanda-tanda radang (sebelum IUD)'),
                    Toggle::make('tumor_ginekologi')->label('Tumor/keganasan ginekologi (sebelum IUD)'),
                ]),
            Section::make('Persetujuan tindakan medis')
                ->columnSpanFull()
                ->description('Hanya disimpan jika nama penandatangan diisi. Diisi oleh bidan.')
                ->relationship(
                    'persetujuanTindakan',
                    condition: fn (?array $state): bool => filled($state['penandatangan_nama'] ?? null)
                )
                ->columns(2)
                ->collapsible()
                ->collapsed()
                ->disabled(fn () => static::bukanBidan())
                ->schema([
                    TextInput::make('penandatangan_nama')->label('Nama yang menyatakan')->maxLength(100),
                    Select::make('penandatangan_jk')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])
                        ->required(fn (Get $get): bool => filled($get('penandatangan_nama'))),
                    TextInput::make('penandatangan_umur')->label('Umur')->numeric()->minValue(0)->maxValue(120),
                    TextInput::make('penandatangan_hp')->label('No. HP')->tel()->maxLength(20),
                    TextInput::make('penandatangan_alamat')->label('Alamat')->maxLength(255)->columnSpanFull(),
                    Select::make('hubungan')->label('Hubungan dengan peserta')->options([
                        'diri_sendiri' => 'Diri sendiri',
                        'orang_tua' => 'Orang tua',
                        'suami' => 'Suami',
                        'istri' => 'Istri',
                        'anak' => 'Anak',
                    ])->required(fn (Get $get): bool => filled($get('penandatangan_nama'))),
                    Select::make('keputusan')->label('Keputusan')->options([
                        'setuju' => 'Setuju', 'menolak' => 'Menolak',
                    ])->required(fn (Get $get): bool => filled($get('penandatangan_nama'))),
                    TextInput::make('tindakan_medis')->label('Tindakan medis')->maxLength(255)->required(fn (Get $get): bool => filled($get('penandatangan_nama'))),
                    DatePicker::make('tanggal')->label('Tanggal')->default(now())->required(fn (Get $get): bool => filled($get('penandatangan_nama'))),
                ]),
        ]);
    }
}
