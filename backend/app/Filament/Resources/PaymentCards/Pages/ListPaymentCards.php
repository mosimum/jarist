<?php

namespace App\Filament\Resources\PaymentCards\Pages;

use App\Filament\Resources\PaymentCards\PaymentCardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentCards extends ListRecords
{
    protected static string $resource = PaymentCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
