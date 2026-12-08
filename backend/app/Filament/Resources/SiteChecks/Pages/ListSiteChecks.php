<?php

namespace App\Filament\Resources\SiteChecks\Pages;

use App\Filament\Resources\SiteChecks\SiteCheckResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSiteChecks extends ListRecords
{
    protected static string $resource = SiteCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
