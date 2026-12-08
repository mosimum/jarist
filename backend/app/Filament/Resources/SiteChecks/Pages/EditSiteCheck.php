<?php

namespace App\Filament\Resources\SiteChecks\Pages;

use App\Filament\Resources\SiteChecks\SiteCheckResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSiteCheck extends EditRecord
{
    protected static string $resource = SiteCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
