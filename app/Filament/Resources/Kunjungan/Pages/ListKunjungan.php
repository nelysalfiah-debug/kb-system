<?php

namespace App\Filament\Resources\Kunjungan\Pages;

use App\Filament\Resources\Kunjungan\KunjunganResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKunjungan extends ListRecords
{
    protected static string $resource = KunjunganResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
