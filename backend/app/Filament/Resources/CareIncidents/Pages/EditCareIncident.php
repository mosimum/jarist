<?php

namespace App\Filament\Resources\CareIncidents\Pages;

use App\Filament\Resources\CareIncidents\CareIncidentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareIncident extends EditRecord
{
    protected static string $resource = CareIncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
