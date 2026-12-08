<?php

namespace App\Filament\Resources\GscProperties\Pages;

use App\Filament\Resources\GscProperties\GscPropertyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGscProperty extends EditRecord
{
    protected static string $resource = GscPropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
