<?php

namespace App\Filament\Resources\CareIncidents\Pages;

use App\Filament\Resources\CareIncidents\CareIncidentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCareIncidents extends ListRecords
{
    protected static string $resource = CareIncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
