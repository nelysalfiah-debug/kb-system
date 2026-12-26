<?php

namespace App\Filament\Resources\MetodeKb\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MetodeKbForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama metode')->required()->maxLength(50)->unique(ignoreRecord: true),
            Select::make('kategori')->label('Kategori')->required()->options([
                'Suntik' => 'Suntik', 'Pil' => 'Pil', 'Implan' => 'Implan',
                'IUD' => 'IUD', 'Kondom' => 'Kondom', 'Steril' => 'Steril',
            ]),
            TextInput::make('kode_kartu')->label('Kode di Kartu Status (1-11)')->numeric()->minValue(1)->maxValue(11),
            TextInput::make('interval_hari')->label('Interval kunjungan ulang (hari)')->numeric()->minValue(1)
                ->helperText('Kosongkan untuk metode tanpa jadwal ulang tetap.'),
            Textarea::make('deskripsi')->label('Deskripsi (tampil di aplikasi Android)')->rows(3),
            Textarea::make('efek_samping')->label('Efek samping (tampil di aplikasi Android)')->rows(3)
                ->helperText('Isi bersama bidan sebelum dipakai.'),
        ])->columns(2);
    }
}
