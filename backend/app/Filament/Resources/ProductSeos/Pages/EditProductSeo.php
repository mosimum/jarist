<?php

namespace App\Filament\Resources\ProductSeos\Pages;

use App\Filament\Resources\ProductSeos\ProductSeoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductSeo extends EditRecord
{
    protected static string $resource = ProductSeoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
