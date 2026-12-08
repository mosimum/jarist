<?php

namespace App\Filament\Resources\CareIncidents\Pages;

use App\Filament\Resources\CareIncidents\CareIncidentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCareIncident extends CreateRecord
{
    protected static string $resource = CareIncidentResource::class;
}
