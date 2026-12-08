<?php

namespace App\Filament\Resources\CareChecks\Pages;

use App\Filament\Resources\CareChecks\CareCheckResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareCheck extends EditRecord
{
    protected static string $resource = CareCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
