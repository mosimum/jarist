<?php

namespace Tests\Feature;

use App\Models\PaymentCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_number_is_encrypted_and_masked(): void
    {
        $card = PaymentCard::create([
            'label' => 'Test',
            'number' => '6219861829068351',
            'holder_name' => 'Test Holder',
            'bank_name' => 'Blou',
            'is_default' => true,
            'is_active' => true,
        ]);

        $raw = \DB::table('payment_cards')->where('id', $card->id)->value('number');

        $this->assertNotSame('6219861829068351', $raw);
        $this->assertSame('6219861829068351', $card->fresh()->fullNumber());
        $this->assertSame('6219-****-****-8351', $card->fresh()->maskedNumber());
    }

    public function test_only_one_default_card(): void
    {
        PaymentCard::create(['label' => 'A', 'number' => '6219861829068351', 'holder_name' => 'A', 'is_default' => true]);
        PaymentCard::create(['label' => 'B', 'number' => '6219861829068352', 'holder_name' => 'B', 'is_default' => true]);

        $this->assertSame(1, PaymentCard::where('is_default', true)->count());
        $this->assertSame('B', PaymentCard::defaultCard()->label);
    }
}
