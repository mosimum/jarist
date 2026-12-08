<?php

namespace App\Modules\Billing\Services;

use App\Services\NotificationService;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ReceiptService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly NotificationService $notifications,
    ) {}

    public function submit(User $user, Invoice $invoice, UploadedFile $file, int $claimedAmount, ?string $reference = null): PaymentReceipt
    {
        if ($invoice->organization_id !== $user->defaultOrganization()?->id) {
            throw new RuntimeException('دسترسی به این فاکتور مجاز نیست.');
        }

        if (! in_array($invoice->status, ['open', 'expired'], true)) {
            throw ValidationException::withMessages(['invoice' => 'این فاکتور در وضعیت قابل پرداخت نیست.']);
        }

        $maxKb = (int) config('jarist.security.max_upload_kb', 8192);

        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages(['file' => 'حجم فایل بیش از حد مجاز است.']);
        }

        $mime = (string) $file->getMimeType();
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages(['file' => 'فقط تصویر JPG/PNG/WebP یا PDF مجاز است.']);
        }

        $hash = hash_file('sha256', $file->getRealPath()) ?: '';

        if (PaymentReceipt::where('invoice_id', $invoice->id)->where('file_hash', $hash)->exists()) {
            throw ValidationException::withMessages(['file' => 'این رسید قبلاً برای همین فاکتور ارسال شده است.']);
        }

        $path = $file->store('receipts/'.$invoice->organization_id.'/'.now()->format('Y/m'), 'local');

        $receipt = PaymentReceipt::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'file_path' => $path,
            'file_hash' => $hash,
            'claimed_amount_toman' => $claimedAmount,
            'reference' => $reference,
            'status' => 'pending',
        ]);

        AuditLog::record('receipt.submitted', [
            'organization_id' => $invoice->organization_id,
            'subject_type' => 'payment_receipt',
            'subject_id' => $receipt->id,
            'meta' => ['invoice_id' => $invoice->id, 'amount' => $claimedAmount],
        ]);

        $this->notifications->notifyOrganization(
            $invoice->organization_id,
            'payment',
            'رسید پرداخت ثبت شد',
            'رسید شما برای بررسی ارسال شد. نتیجه اطلاع داده می‌شود.',
            '/app/wallet',
        );

        return $receipt;
    }

    public function approve(PaymentReceipt $receipt, User $admin, ?string $note = null): void
    {
        if ($receipt->status !== 'pending') {
            throw new RuntimeException('این رسید قبلاً بررسی شده است.');
        }

        $invoice = $receipt->invoice;

        $this->payments->markPaidManually($invoice, $admin, 'receipt', (int) $receipt->claimed_amount_toman);

        $receipt->update([
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);

        $this->notifications->notifyOrganization(
            $invoice->organization_id,
            'payment',
            'رسید پرداخت تأیید شد',
            'فاکتور '.$invoice->number.' تسویه شد.',
            '/app/wallet',
        );
    }

    public function reject(PaymentReceipt $receipt, User $admin, string $note): void
    {
        if ($receipt->status !== 'pending') {
            throw new RuntimeException('این رسید قبلاً بررسی شده است.');
        }

        $receipt->update([
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);

        $this->notifications->notifyOrganization(
            $receipt->organization_id,
            'payment',
            'رسید پرداخت رد شد',
            $note,
            '/app/wallet',
        );
    }

    public function signedUrl(PaymentReceipt $receipt): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'media.receipt',
            now()->addMinutes(15),
            ['receipt' => $receipt->id],
        );
    }
}
