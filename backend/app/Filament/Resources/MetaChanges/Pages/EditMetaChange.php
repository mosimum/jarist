<?php

namespace App\Filament\Resources\MetaChanges\Pages;

use App\Filament\Resources\MetaChanges\MetaChangeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMetaChange extends EditRecord
{
    protected static string $resource = MetaChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
