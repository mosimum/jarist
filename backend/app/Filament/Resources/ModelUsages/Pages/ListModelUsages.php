<?php

namespace App\Filament\Resources\ModelUsages\Pages;

use App\Filament\Resources\ModelUsages\ModelUsageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListModelUsages extends ListRecords
{
    protected static string $resource = ModelUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
