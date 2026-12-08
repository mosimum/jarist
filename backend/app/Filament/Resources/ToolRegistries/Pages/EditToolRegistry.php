<?php

namespace App\Filament\Resources\ToolRegistries\Pages;

use App\Filament\Resources\ToolRegistries\ToolRegistryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditToolRegistry extends EditRecord
{
    protected static string $resource = ToolRegistryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
