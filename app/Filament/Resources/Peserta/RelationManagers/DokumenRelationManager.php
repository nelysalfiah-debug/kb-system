<?php

namespace App\Filament\Resources\Peserta\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/** Berkas pendukung peserta. Disimpan di disk privat (tidak dapat dibuka lewat URL publik). */
class DokumenRelationManager extends RelationManager
{
    protected static string $relationship = 'dokumen';

    protected static ?string $title = 'Dokumen';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('jenis')
                ->label('Jenis dokumen')
                ->options([
                    'Kartu status peserta' => 'Kartu status peserta',
                    'Kartu suntik' => 'Kartu suntik',
                    'Surat persetujuan tindakan' => 'Surat persetujuan tindakan',
                    'Fotokopi KK / KTP' => 'Fotokopi KK / KTP',
                    'Lainnya' => 'Lainnya',
                ])
                ->required(),
            FileUpload::make('file_path')
                ->label('Berkas')
                ->disk('local')
                ->directory('dokumen-peserta')
                ->visibility('private')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(5120)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('jenis')
            ->columns([
                TextColumn::make('jenis')->label('Jenis')->searchable(),
                TextColumn::make('file_path')->label('Berkas')->formatStateUsing(fn (string $state) => basename($state)),
                TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('unduh')
                    ->label('Unduh')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn ($record) => Storage::disk('local')->download($record->file_path)),
                DeleteAction::make(),
            ]);
    }
}
