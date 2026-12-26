<?php

namespace App\Filament\Resources\MetodeKb\Pages;

use App\Filament\Resources\MetodeKb\MetodeKbResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMetodeKb extends ManageRecords
{
    protected static string $resource = MetodeKbResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
