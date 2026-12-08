<?php

namespace App\Filament\Resources\AgentThreads\Pages;

use App\Filament\Resources\AgentThreads\AgentThreadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAgentThreads extends ListRecords
{
    protected static string $resource = AgentThreadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
