<?php

namespace App\Filament\Resources\CreditLedgers\Pages;

use App\Filament\Resources\CreditLedgers\CreditLedgerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCreditLedgers extends ListRecords
{
    protected static string $resource = CreditLedgerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
