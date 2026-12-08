<?php

namespace App\Filament\Resources\CreditLedgers\Pages;

use App\Filament\Resources\CreditLedgers\CreditLedgerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCreditLedger extends EditRecord
{
    protected static string $resource = CreditLedgerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
