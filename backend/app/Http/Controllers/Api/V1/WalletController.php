<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CreditLedger;
use App\Models\Invoice;
use App\Models\PaymentCard;
use App\Models\PaymentReceipt;
use App\Models\Plan;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Services\ReceiptService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WalletController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly ReceiptService $receipts,
    ) {}

    public function summary(Request $request)
    {
        $organization = $request->attributes->get('organization');
        $subscription = $organization->activeSubscription()?->load('plan');
        $monthStart = now()->startOfMonth();

        return ApiResponse::ok([
            'balance' => (int) $organization->credit_balance,
            'plan' => $subscription?->plan ? [
                'key' => $subscription->plan->key,
                'name' => $subscription->plan->name,
                'period' => $subscription->plan->period,
                'credits' => $subscription->plan->credits,
                'ends_at' => $subscription->ends_at,
            ] : null,
            'plan_key' => $organization->plan_key,
            'used_this_month' => (int) \App\Models\UsageEvent::where('organization_id', $organization->id)
                ->where('created_at', '>=', $monthStart)->sum('credits'),
            'granted_this_month' => (int) CreditLedger::where('organization_id', $organization->id)
                ->where('amount', '>', 0)->where('created_at', '>=', $monthStart)->sum('amount'),
            'open_invoices' => Invoice::where('organization_id', $organization->id)->where('status', 'open')->count(),
            'zarinpal_available' => app(\App\Modules\Billing\Services\ZarinpalService::class)->isConfigured(),
            'cards' => PaymentCard::where('is_active', true)->orderByDesc('is_default')->orderBy('sort')->get()
                ->map(fn (PaymentCard $card) => [
                    'id' => $card->id,
                    'label' => $card->label,
                    'masked_number' => $card->maskedNumber(),
                    'holder_name' => $card->holder_name,
                    'bank_name' => $card->bank_name,
                    'sheba' => $card->sheba,
                ]),
        ]);
    }

    public function ledger(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $entries = CreditLedger::where('organization_id', $organization->id)
            ->latest('created_at')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return ApiResponse::paginated($entries);
    }

    public function invoices(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $invoices = Invoice::where('organization_id', $organization->id)
            ->withCount('items')
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($invoices, fn (Invoice $invoice) => $this->invoicePayload($invoice));
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        $organization = $request->attributes->get('organization');

        if ($invoice->organization_id !== $organization->id) {
            return ApiResponse::error('فاکتور پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($this->invoicePayload($invoice->load(['items', 'transactions', 'receipts'])));
    }

    public function topUp(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'amount_toman' => ['required', 'integer', 'min:50000', 'max:500000000'],
            'credits' => ['nullable', 'integer', 'min:1'],
        ]);

        $invoice = $this->invoices->createTopUp($organization, (int) $data['amount_toman'], $data['credits'] ?? null);

        return ApiResponse::created($this->invoicePayload($invoice->load('items')));
    }

    public function subscribe(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'plan_key' => ['required', 'string'],
        ]);

        $plan = Plan::where('key', $data['plan_key'])->where('is_active', true)->first();

        if (! $plan) {
            return ApiResponse::error('پلن انتخابی موجود نیست.', 'plan_not_found', 404);
        }

        $invoice = $this->invoices->createForPlan($organization, $plan);

        return ApiResponse::created($this->invoicePayload($invoice->load('items')));
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'gateway' => ['nullable', Rule::in(['zarinpal'])],
        ]);

        $organization = $request->attributes->get('organization');

        if ($invoice->organization_id !== $organization->id) {
            return ApiResponse::error('فاکتور پیدا نشد.', 'not_found', 404);
        }

        $result = $this->payments->initiate($request->user(), $invoice);

        return ApiResponse::ok($result);
    }

    public function paymentInstructions(Request $request, Invoice $invoice)
    {
        $organization = $request->attributes->get('organization');

        if ($invoice->organization_id !== $organization->id) {
            return ApiResponse::error('فاکتور پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok([
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'total_toman' => $invoice->total_toman,
            ],
            'reference' => $invoice->number,
            'cards' => PaymentCard::where('is_active', true)->orderByDesc('is_default')->orderBy('sort')->get()
                ->map(fn (PaymentCard $card) => [
                    'id' => $card->id,
                    'label' => $card->label,
                    'number' => $card->fullNumber(),
                    'holder_name' => $card->holder_name,
                    'bank_name' => $card->bank_name,
                    'sheba' => $card->sheba,
                ]),
            'instructions' => 'مبلغ فاکتور را به یکی از کارت‌های زیر واریز کنید و رسید را در همین صفحه بارگذاری کنید. کد پیگیری را در توضیحات واریز بنویسید.',
        ]);
    }

    public function submitReceipt(Request $request, Invoice $invoice)
    {
        $organization = $request->attributes->get('organization');

        if ($invoice->organization_id !== $organization->id) {
            return ApiResponse::error('فاکتور پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'file' => ['required', 'file', 'max:8192'],
            'claimed_amount_toman' => ['required', 'integer', 'min:1000'],
            'reference' => ['nullable', 'string', 'max:60'],
        ]);

        $receipt = $this->receipts->submit(
            $request->user(),
            $invoice,
            $request->file('file'),
            (int) $data['claimed_amount_toman'],
            $data['reference'] ?? null,
        );

        return ApiResponse::created([
            'id' => $receipt->id,
            'status' => $receipt->status,
            'message' => 'رسید ارسال شد و پس از بررسی تأیید می‌شود.',
        ]);
    }

    public function receipts(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $receipts = PaymentReceipt::where('organization_id', $organization->id)
            ->latest()->paginate(20);

        return ApiResponse::paginated($receipts, fn (PaymentReceipt $receipt) => [
            'id' => $receipt->id,
            'invoice_id' => $receipt->invoice_id,
            'claimed_amount_toman' => $receipt->claimed_amount_toman,
            'status' => $receipt->status,
            'review_note' => $receipt->review_note,
            'created_at' => $receipt->created_at,
            'reviewed_at' => $receipt->reviewed_at,
        ]);
    }

    private function invoicePayload(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'title' => $invoice->title,
            'amount_toman' => $invoice->amount_toman,
            'total_toman' => $invoice->total_toman,
            'status' => $invoice->status,
            'source' => $invoice->source,
            'paid_at' => $invoice->paid_at,
            'expires_at' => $invoice->expires_at,
            'created_at' => $invoice->created_at,
            'items' => $invoice->relationLoaded('items') ? $invoice->items->map(fn ($item) => [
                'title' => $item->title,
                'quantity' => $item->quantity,
                'unit_price_toman' => $item->unit_price_toman,
                'total_toman' => $item->total_toman,
            ]) : [],
            'transactions' => $invoice->relationLoaded('transactions') ? $invoice->transactions->map(fn ($tx) => [
                'id' => $tx->id,
                'gateway' => $tx->gateway,
                'status' => $tx->status,
                'ref_id' => $tx->ref_id,
                'created_at' => $tx->created_at,
            ]) : [],
            'receipts' => $invoice->relationLoaded('receipts') ? $invoice->receipts->map(fn ($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'claimed_amount_toman' => $r->claimed_amount_toman,
                'created_at' => $r->created_at,
            ]) : [],
        ];
    }
}
