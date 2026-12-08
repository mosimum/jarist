<?php

namespace App\Filament\Resources\PaymentCards\Pages;

use App\Filament\Resources\PaymentCards\PaymentCardResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentCard extends CreateRecord
{
    protected static string $resource = PaymentCardResource::class;
}
