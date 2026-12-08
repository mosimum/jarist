<?php

namespace App\Filament\Resources\BrandKits\Pages;

use App\Filament\Resources\BrandKits\BrandKitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBrandKit extends EditRecord
{
    protected static string $resource = BrandKitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
