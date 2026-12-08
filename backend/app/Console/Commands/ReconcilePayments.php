<?php

namespace App\Console\Commands;

use App\Models\PaymentTransaction;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Services\ZarinpalService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--days=3}';

    protected $description = 'Reconcile pending Zarinpal transactions against the gateway';

    public function handle(ZarinpalService $zarinpal, PaymentService $payments): int
    {
        if (! $zarinpal->isConfigured()) {
            $this->warn('Zarinpal is not configured; skipping reconciliation.');

            return self::SUCCESS;
        }

        $transactions = PaymentTransaction::where('status', 'pending')
            ->where('gateway', 'zarinpal')
            ->where('created_at', '>=', now()->subDays((int) $this->option('days')))
            ->get();

        $fixed = 0;

        foreach ($transactions as $transaction) {
            $verify = $zarinpal->verify($transaction->authority, (int) $transaction->amount_toman);

            if ($verify['success']) {
                $payments->handleCallback($transaction->authority, 'OK');
                $fixed++;
                $this->info("Settled transaction {$transaction->id}");
            }
        }

        $this->info("Checked {$transactions->count()} transactions, settled {$fixed}.");

        return self::SUCCESS;
    }
}
