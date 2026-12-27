<?php

namespace App\Filament\Resources\Peserta\Pages;

use App\Filament\Resources\Peserta\PesertaResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPeserta extends EditRecord
{
    protected static string $resource = PesertaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cetak_riwayat')
                ->label('Cetak riwayat')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('cetak.riwayat', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
