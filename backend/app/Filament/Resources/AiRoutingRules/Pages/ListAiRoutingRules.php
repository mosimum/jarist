<?php

namespace App\Filament\Resources\AiRoutingRules\Pages;

use App\Filament\Resources\AiRoutingRules\AiRoutingRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAiRoutingRules extends ListRecords
{
    protected static string $resource = AiRoutingRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
