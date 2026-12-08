<?php

namespace App\Filament\Resources\GscProperties\Pages;

use App\Filament\Resources\GscProperties\GscPropertyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGscProperties extends ListRecords
{
    protected static string $resource = GscPropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
