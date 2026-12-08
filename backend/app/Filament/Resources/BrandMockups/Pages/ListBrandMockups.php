<?php

namespace App\Filament\Resources\BrandMockups\Pages;

use App\Filament\Resources\BrandMockups\BrandMockupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBrandMockups extends ListRecords
{
    protected static string $resource = BrandMockupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
