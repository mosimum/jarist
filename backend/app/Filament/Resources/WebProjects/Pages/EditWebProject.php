<?php

namespace App\Filament\Resources\WebProjects\Pages;

use App\Filament\Resources\WebProjects\WebProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebProject extends EditRecord
{
    protected static string $resource = WebProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
