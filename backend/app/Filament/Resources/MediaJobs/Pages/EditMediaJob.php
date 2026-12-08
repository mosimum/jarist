<?php

namespace App\Filament\Resources\MediaJobs\Pages;

use App\Filament\Resources\MediaJobs\MediaJobResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMediaJob extends EditRecord
{
    protected static string $resource = MediaJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
