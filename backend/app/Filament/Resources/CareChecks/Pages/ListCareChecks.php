<?php

namespace App\Filament\Resources\CareChecks\Pages;

use App\Filament\Resources\CareChecks\CareCheckResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCareChecks extends ListRecords
{
    protected static string $resource = CareCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
