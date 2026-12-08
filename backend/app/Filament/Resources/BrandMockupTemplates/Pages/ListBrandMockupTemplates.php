<?php

namespace App\Filament\Resources\BrandMockupTemplates\Pages;

use App\Filament\Resources\BrandMockupTemplates\BrandMockupTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBrandMockupTemplates extends ListRecords
{
    protected static string $resource = BrandMockupTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
