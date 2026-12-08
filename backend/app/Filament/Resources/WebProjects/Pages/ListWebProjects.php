<?php

namespace App\Filament\Resources\WebProjects\Pages;

use App\Filament\Resources\WebProjects\WebProjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebProjects extends ListRecords
{
    protected static string $resource = WebProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
