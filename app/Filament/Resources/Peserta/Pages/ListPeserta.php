<?php

namespace App\Filament\Resources\Peserta\Pages;

use App\Filament\Resources\Peserta\PesertaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPeserta extends ListRecords
{
    protected static string $resource = PesertaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
