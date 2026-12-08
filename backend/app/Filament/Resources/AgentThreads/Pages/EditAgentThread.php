<?php

namespace App\Filament\Resources\AgentThreads\Pages;

use App\Filament\Resources\AgentThreads\AgentThreadResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAgentThread extends EditRecord
{
    protected static string $resource = AgentThreadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
