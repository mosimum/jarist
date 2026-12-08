<?php

namespace App\Filament\Resources\PaymentCards\Pages;

use App\Filament\Resources\PaymentCards\PaymentCardResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentCard extends EditRecord
{
    protected static string $resource = PaymentCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
