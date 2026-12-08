<?php

namespace App\Filament\Resources\MediaJobs\Pages;

use App\Filament\Resources\MediaJobs\MediaJobResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMediaJobs extends ListRecords
{
    protected static string $resource = MediaJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
