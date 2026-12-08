<?php

namespace App\Filament\Resources\ToolRegistries\Pages;

use App\Filament\Resources\ToolRegistries\ToolRegistryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListToolRegistries extends ListRecords
{
    protected static string $resource = ToolRegistryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
