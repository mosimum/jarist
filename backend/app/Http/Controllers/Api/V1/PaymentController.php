<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentReceipt;
use App\Modules\Billing\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function callback(Request $request)
    {
        $authority = (string) ($request->query('Authority') ?? $request->query('authority'));
        $status = $request->query('Status') ?? $request->query('status');

        if ($authority === '') {
            return redirect(rtrim((string) config('jarist.frontend_url'), '/').'/app/wallet?payment=invalid');
        }

        $url = $this->payments->handleCallback($authority, $status ? (string) $status : null);

        return redirect($url);
    }

    public function receipt(Request $request, PaymentReceipt $receipt)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'لینک منقضی شده است.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($receipt->file_path)) {
            abort(404);
        }

        return $disk->response($receipt->file_path);
    }
}
