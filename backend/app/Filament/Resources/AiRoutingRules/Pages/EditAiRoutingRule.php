<?php

namespace App\Filament\Resources\AiRoutingRules\Pages;

use App\Filament\Resources\AiRoutingRules\AiRoutingRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAiRoutingRule extends EditRecord
{
    protected static string $resource = AiRoutingRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
