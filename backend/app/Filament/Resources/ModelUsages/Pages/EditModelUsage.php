<?php

namespace App\Filament\Resources\ModelUsages\Pages;

use App\Filament\Resources\ModelUsages\ModelUsageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditModelUsage extends EditRecord
{
    protected static string $resource = ModelUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
