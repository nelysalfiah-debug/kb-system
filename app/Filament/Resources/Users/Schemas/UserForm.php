<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(100)->unique(ignoreRecord: true),
            Select::make('role')->label('Peran')->required()->options([
                'admin' => 'Admin (asisten bidan)',
                'bidan' => 'Bidan',
                'pasien' => 'Pasien (aplikasi Android)',
            ]),
            TextInput::make('nip')->label('NIP (untuk bidan)')->maxLength(30),
            TextInput::make('password')
                ->label('Kata sandi')
                ->password()
                ->revealable()
                ->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText('Saat mengubah pengguna, kosongkan jika kata sandi tidak diganti.'),
            Toggle::make('is_active')->label('Akun aktif')->default(true),
        ])->columns(2);
    }
}
