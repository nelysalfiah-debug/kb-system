<?php

namespace App\Filament\Resources\PengaturanPraktik\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PengaturanPraktikForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama_praktik')->label('Nama praktik')->required()->maxLength(100),
            TextInput::make('kode_faskes')->label('Kode faskes KB')->maxLength(30),
            TextInput::make('alamat')->label('Alamat')->maxLength(255),
            TextInput::make('kota')->label('Kota (untuk surat dan cetakan)')->maxLength(50),
        ])->columns(2);
    }
}
