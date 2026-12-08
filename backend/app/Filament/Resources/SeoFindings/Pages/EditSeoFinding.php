<?php

namespace App\Filament\Resources\SeoFindings\Pages;

use App\Filament\Resources\SeoFindings\SeoFindingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSeoFinding extends EditRecord
{
    protected static string $resource = SeoFindingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
