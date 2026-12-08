<?php

namespace App\Modules\Billing\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\OutboxEvent;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\CreditService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly ZarinpalService $zarinpal,
        private readonly CreditService $credits,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @return array{payment_url: string, authority: string, transaction_id: string}
     */
    public function initiate(User $user, Invoice $invoice): array
    {
        if (! $this->zarinpal->isConfigured()) {
            throw new RuntimeException('Ø¯Ø±Ú¯Ø§Ù‡ Ù¾Ø±Ø¯Ø§Ø®Øª Ø¢Ù†Ù„Ø§ÛŒÙ† ÙØ¹Ø§Ù„ Ù†ÛŒØ³Øª. Ù…ÛŒâ€ŒØªÙˆØ§Ù†ÛŒØ¯ Ø§Ø² Ú©Ø§Ø±Øªâ€ŒØ¨Ù‡â€ŒÚ©Ø§Ø±Øª Ø§Ø³ØªÙØ§Ø¯Ù‡ Ú©Ù†ÛŒØ¯.');
        }

        if ($invoice->organization_id !== $user->defaultOrganization()?->id) {
            throw new RuntimeException('Ø¯Ø³ØªØ±Ø³ÛŒ Ø¨Ù‡ Ø§ÛŒÙ† ÙØ§Ú©ØªÙˆØ± Ù…Ø¬Ø§Ø² Ù†ÛŒØ³Øª.');
        }

        if (! $invoice->isPayable()) {
            throw new RuntimeException('Ø§ÛŒÙ† ÙØ§Ú©ØªÙˆØ± Ù‚Ø§Ø¨Ù„ Ù¾Ø±Ø¯Ø§Ø®Øª Ù†ÛŒØ³Øª.');
        }

        $result = $this->zarinpal->request(
            (int) $invoice->total_toman,
            'Ù¾Ø±Ø¯Ø§Ø®Øª ÙØ§Ú©ØªÙˆØ± '.$invoice->number.' - Ø¬Ø§Ø±ÛŒØ³Øª',
            (string) config('jarist.zarinpal.callback_url'),
            $user->phone,
            $user->email,
        );

        $transaction = PaymentTransaction::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'gateway' => 'zarinpal',
            'authority' => $result['authority'],
            'amount_toman' => $invoice->total_toman,
            'status' => 'pending',
            'raw' => null,
        ]);

        AuditLog::record('payment.initiated', [
            'organization_id' => $invoice->organization_id,
            'subject_type' => 'payment_transaction',
            'subject_id' => $transaction->id,
            'after' => ['amount' => $invoice->total_toman, 'gateway' => 'zarinpal'],
        ]);

        return [
            'payment_url' => $result['payment_url'],
            'authority' => $result['authority'],
            'transaction_id' => $transaction->id,
        ];
    }

    /**
     * Handle gateway callback. Returns frontend redirect URL.
     */
    public function handleCallback(string $authority, ?string $status): string
    {
        $frontend = rtrim((string) config('jarist.frontend_url'), '/');

        $transaction = PaymentTransaction::where('authority', $authority)->first();

        if (! $transaction) {
            return $frontend.'/app/wallet?payment=not_found';
        }

        if ($transaction->status === 'paid') {
            return $frontend.'/app/wallet?payment=already_paid&invoice='.$transaction->invoice_id;
        }

        if (strtoupper((string) $status) !== 'OK') {
            $transaction->update(['status' => 'cancelled']);
            AuditLog::record('payment.cancelled', [
                'organization_id' => $transaction->organization_id,
                'subject_type' => 'payment_transaction',
                'subject_id' => $transaction->id,
            ]);

            return $frontend.'/app/wallet?payment=cancelled&invoice='.$transaction->invoice_id;
        }

        $verify = $this->zarinpal->verify($authority, (int) $transaction->amount_toman);

        if (! $verify['success']) {
            $transaction->update(['status' => 'failed', 'raw' => json_encode($verify['raw'], JSON_UNESCAPED_UNICODE)]);

            return $frontend.'/app/wallet?payment=failed&invoice='.$transaction->invoice_id;
        }

        DB::transaction(function () use ($transaction, $verify) {
            $locked = PaymentTransaction::query()->lockForUpdate()->find($transaction->id);

            if (! $locked || $locked->status === 'paid') {
                return;
            }

            $locked->update([
                'status' => 'paid',
                'ref_id' => $verify['ref_id'],
                'card_pan' => $verify['card_pan'],
                'fee_toman' => $verify['fee'],
                'raw' => json_encode($verify['raw'], JSON_UNESCAPED_UNICODE),
                'paid_at' => now(),
            ]);

            $invoice = Invoice::query()->lockForUpdate()->find($locked->invoice_id);
            $this->credits->settleInvoice($invoice);

            $this->notifications->notifyOrganization(
                $invoice->organization_id,
                'payment',
                'Ù¾Ø±Ø¯Ø§Ø®Øª Ø¨Ø§ Ù…ÙˆÙÙ‚ÛŒØª Ø§Ù†Ø¬Ø§Ù… Ø´Ø¯',
                'ÙØ§Ú©ØªÙˆØ± '.$invoice->number.' ØªØ³ÙˆÛŒÙ‡ Ø´Ø¯.',
                '/app/wallet',
            );

            AuditLog::record('payment.paid', [
                'organization_id' => $locked->organization_id,
                'subject_type' => 'payment_transaction',
                'subject_id' => $locked->id,
                'after' => ['ref_id' => $verify['ref_id'], 'amount' => $locked->amount_toman],
            ]);

            OutboxEvent::record('payment.paid', [
                'transaction_id' => $locked->id,
                'invoice_id' => $locked->invoice_id,
            ], 'payment_transaction', $locked->id);
        });

        app(\App\Modules\Workflow\Services\WorkflowService::class)->dispatchEvent('payment.paid', $transaction->organization_id, [
            'invoice_id' => $transaction->invoice_id,
            'amount' => $transaction->amount_toman,
        ]);

        return $frontend.'/app/wallet?payment=success&invoice='.$transaction->invoice_id;
    }

    /**
     * Mark an invoice paid through a manual source (card-to-card receipt).
     */
    public function markPaidManually(Invoice $invoice, User $actor, string $source = 'receipt', ?int $paidAmount = null): void
    {
        DB::transaction(function () use ($invoice, $actor, $source, $paidAmount) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $this->credits->settleInvoice($locked, $actor);

            $overpay = max(0, (int) ($paidAmount ?? $locked->total_toman) - (int) $locked->total_toman);

            if ($overpay > 0) {
                $this->credits->grant(
                    $locked->organization,
                    max(1, (int) floor($overpay / 1000)),
                    'Ø§Ø¹ØªØ¨Ø§Ø± Ù…Ø§Ø²Ø§Ø¯ Ù¾Ø±Ø¯Ø§Ø®Øª',
                    'overpay:'.$locked->id,
                    ['type' => 'invoice', 'id' => $locked->id],
                    $actor,
                );
            }

            AuditLog::record('invoice.paid_manual', [
                'organization_id' => $locked->organization_id,
                'actor_id' => $actor->id,
                'actor_type' => 'admin',
                'subject_type' => 'invoice',
                'subject_id' => $locked->id,
                'after' => ['source' => $source, 'amount' => $paidAmount ?? $locked->total_toman],
            ]);
        });
    }
}
