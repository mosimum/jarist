<?php

namespace App\Filament\Resources\SeoFindings\Pages;

use App\Filament\Resources\SeoFindings\SeoFindingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSeoFindings extends ListRecords
{
    protected static string $resource = SeoFindingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
