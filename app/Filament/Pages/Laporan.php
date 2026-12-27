<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class Laporan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Analisis';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Laporan Bulanan';

    protected string $view = 'filament.pages.laporan';
}
