<?php

namespace Database\Seeders;

use App\Models\PaymentCard;
use Illuminate\Database\Seeder;

class PaymentCardSeeder extends Seeder
{
    public function run(): void
    {
        $number = preg_replace('/\D/', '', (string) env('PAYMENT_CARD_NUMBER', '6219861829068351'));

        PaymentCard::updateOrCreate(
            ['label' => 'کارت اصلی'],
            [
                'number' => $number,
                'holder_name' => env('PAYMENT_CARD_HOLDER', 'سیدمحمد موسوی'),
                'bank_name' => env('PAYMENT_CARD_BANK', 'بلوبانک'),
                'sheba' => env('PAYMENT_CARD_SHEBA'),
                'is_default' => true,
                'is_active' => true,
                'sort' => 1,
            ],
        );
    }
}
