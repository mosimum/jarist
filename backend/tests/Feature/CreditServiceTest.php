<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditServiceTest extends TestCase
{
    use RefreshDatabase;

    private function organization(int $credits = 100): Organization
    {
        $user = User::create(['phone' => '09120000009', 'status' => 'active']);
        $org = Organization::create(['name' => 'Credit Org', 'owner_id' => $user->id, 'credit_balance' => $credits]);
        Membership::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => 'owner']);

        return $org;
    }

    public function test_reserve_and_release_restore_balance(): void
    {
        $org = $this->organization(100);
        $service = app(CreditService::class);

        $reservation = $service->reserve($org, 30, 'test', 'res-1');

        $this->assertSame(70, $org->fresh()->credit_balance);

        $service->release($reservation);

        $this->assertSame(100, $org->fresh()->credit_balance);
        $this->assertSame('released', $reservation->fresh()->status);
    }

    public function test_reserve_twice_with_same_key_is_idempotent(): void
    {
        $org = $this->organization(100);
        $service = app(CreditService::class);

        $first = $service->reserve($org, 30, 'test', 'same-key');
        $second = $service->reserve($org, 30, 'test', 'same-key');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(70, $org->fresh()->credit_balance);
    }

    public function test_reserve_fails_when_balance_is_insufficient(): void
    {
        $org = $this->organization(10);

        $this->expectException(\RuntimeException::class);

        app(CreditService::class)->reserve($org, 30, 'test', 'too-much');
    }

    public function test_invoice_settlement_grants_credits_only_once(): void
    {
        $org = $this->organization(0);

        $invoice = Invoice::create([
            'organization_id' => $org->id,
            'number' => 'JR-TEST-2',
            'title' => 'Topup',
            'amount_toman' => 100000,
            'total_toman' => 100000,
            'status' => 'open',
            'source' => 'topup',
            'meta' => ['credits' => 500],
        ]);

        $service = app(CreditService::class);
        $service->settleInvoice($invoice);
        $service->settleInvoice($invoice->fresh());

        $this->assertSame(500, $org->fresh()->credit_balance);
        $this->assertSame('paid', $invoice->fresh()->status);
    }
}
