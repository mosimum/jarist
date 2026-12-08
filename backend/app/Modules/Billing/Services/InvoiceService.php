<?php

namespace App\Modules\Billing\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function createForPlan(Organization $organization, Plan $plan, ?User $user = null): Invoice
    {
        return DB::transaction(function () use ($organization, $plan, $user) {
            $invoice = Invoice::create([
                'organization_id' => $organization->id,
                'number' => Invoice::nextNumber(),
                'title' => 'اشتراک '.$plan->name,
                'amount_toman' => $plan->price_toman,
                'total_toman' => $plan->price_toman,
                'status' => 'open',
                'source' => 'subscription',
                'expires_at' => now()->addDays(3),
                'meta' => [
                    'plan_id' => $plan->id,
                    'plan_key' => $plan->key,
                    'credits' => $plan->credits,
                    'period' => $plan->period,
                ],
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'title' => $plan->name,
                'quantity' => 1,
                'unit_price_toman' => $plan->price_toman,
                'total_toman' => $plan->price_toman,
            ]);

            return $invoice;
        });
    }

    public function createTopUp(Organization $organization, int $amountToman, ?int $credits = null): Invoice
    {
        $credits ??= (int) floor($amountToman / 1000);

        return DB::transaction(function () use ($organization, $amountToman, $credits) {
            $invoice = Invoice::create([
                'organization_id' => $organization->id,
                'number' => Invoice::nextNumber(),
                'title' => 'شارژ کیف پول',
                'amount_toman' => $amountToman,
                'total_toman' => $amountToman,
                'status' => 'open',
                'source' => 'topup',
                'expires_at' => now()->addDays(3),
                'meta' => ['credits' => $credits],
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'title' => 'اعتبار کیف پول',
                'quantity' => 1,
                'unit_price_toman' => $amountToman,
                'total_toman' => $amountToman,
            ]);

            return $invoice;
        });
    }

    public function cancel(Invoice $invoice): void
    {
        if ($invoice->status === 'open') {
            $invoice->update(['status' => 'cancelled']);
        }
    }
}
