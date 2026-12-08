<?php

namespace App\Filament\Resources\ProductSeos\Pages;

use App\Filament\Resources\ProductSeos\ProductSeoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProductSeos extends ListRecords
{
    protected static string $resource = ProductSeoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
