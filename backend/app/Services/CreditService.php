<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\CreditLedger;
use App\Models\CreditReservation;
use App\Models\OutboxEvent;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreditService
{
    /**
     * Add credits with an immutable ledger entry. Idempotent by key.
     */
    public function grant(
        Organization $organization,
        int $amount,
        string $reason,
        ?string $idempotencyKey = null,
        ?array $refs = null,
        ?User $actor = null,
        ?string $projectId = null,
    ): CreditLedger {
        if ($amount <= 0) {
            throw new RuntimeException('Ù…Ù‚Ø¯Ø§Ø± Ø§Ø¹ØªØ¨Ø§Ø± Ø¨Ø§ÛŒØ¯ Ù…Ø«Ø¨Øª Ø¨Ø§Ø´Ø¯.');
        }

        return DB::transaction(function () use ($organization, $amount, $reason, $idempotencyKey, $refs, $actor, $projectId) {
            if ($idempotencyKey) {
                $existing = CreditLedger::where('organization_id', $organization->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $org = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $org->credit_balance = (int) $org->credit_balance + $amount;
            $org->save();

            return CreditLedger::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'type' => 'grant',
                'amount' => $amount,
                'balance_after' => $org->credit_balance,
                'reason' => $reason,
                'reference_type' => $refs['type'] ?? null,
                'reference_id' => $refs['id'] ?? null,
                'created_by' => $actor?->id,
                'idempotency_key' => $idempotencyKey,
                'created_at' => now(),
            ]);
        });
    }

    public function reserve(
        Organization $organization,
        int $amount,
        string $reason,
        string $idempotencyKey,
        ?string $projectId = null,
        ?User $actor = null,
    ): CreditReservation {
        if ($amount <= 0) {
            throw new RuntimeException('Ù…Ù‚Ø¯Ø§Ø± Ø§Ø¹ØªØ¨Ø§Ø± Ø¨Ø§ÛŒØ¯ Ù…Ø«Ø¨Øª Ø¨Ø§Ø´Ø¯.');
        }

        return DB::transaction(function () use ($organization, $amount, $reason, $idempotencyKey, $projectId, $actor) {
            $existing = CreditReservation::where('organization_id', $organization->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }

            $org = Organization::query()->lockForUpdate()->findOrFail($organization->id);

            if ((int) $org->credit_balance < $amount) {
                throw new RuntimeException('Ø§Ø¹ØªØ¨Ø§Ø± Ú©Ø§ÙÛŒ Ù†ÛŒØ³Øª. Ù„Ø·ÙØ§Ù‹ Ú©ÛŒÙ Ù¾ÙˆÙ„ Ø±Ø§ Ø´Ø§Ø±Ú˜ Ú©Ù†ÛŒØ¯.');
            }

            $org->credit_balance = (int) $org->credit_balance - $amount;
            $org->save();

            $reservation = CreditReservation::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'status' => 'held',
                'amount' => $amount,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason,
            ]);

            CreditLedger::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'type' => 'reserve',
                'amount' => -$amount,
                'balance_after' => $org->credit_balance,
                'reason' => $reason,
                'reference_type' => 'credit_reservation',
                'reference_id' => $reservation->id,
                'created_by' => $actor?->id,
                'idempotency_key' => 'reserve:'.$idempotencyKey,
                'created_at' => now(),
            ]);

            UsageEvent::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'category' => $reason,
                'reference_type' => 'credit_reservation',
                'reference_id' => $reservation->id,
                'credits' => $amount,
                'created_at' => now(),
            ]);

            return $reservation;
        });
    }

    public function capture(CreditReservation $reservation): void
    {
        if ($reservation->status !== 'held') {
            return;
        }

        $reservation->update(['status' => 'captured']);
    }

    public function release(CreditReservation $reservation, ?string $reason = null): void
    {
        DB::transaction(function () use ($reservation, $reason) {
            $fresh = CreditReservation::query()->lockForUpdate()->find($reservation->id);
            if (! $fresh || $fresh->status !== 'held') {
                return;
            }

            $org = Organization::query()->lockForUpdate()->findOrFail($fresh->organization_id);
            $org->credit_balance = (int) $org->credit_balance + (int) $fresh->amount;
            $org->save();

            $fresh->update(['status' => 'released']);

            CreditLedger::create([
                'organization_id' => $org->id,
                'project_id' => $fresh->project_id,
                'type' => 'release',
                'amount' => (int) $fresh->amount,
                'balance_after' => $org->credit_balance,
                'reason' => $reason ?? 'Ø¢Ø²Ø§Ø¯Ø³Ø§Ø²ÛŒ Ø§Ø¹ØªØ¨Ø§Ø± Ø±Ø²Ø±ÙˆØ´Ø¯Ù‡',
                'reference_type' => 'credit_reservation',
                'reference_id' => $fresh->id,
                'idempotency_key' => 'release:'.$fresh->id,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Deduct credits immediately for a direct (non-agent) action.
     */
    public function charge(
        Organization $organization,
        int $amount,
        string $reason,
        ?string $idempotencyKey = null,
        ?array $refs = null,
        ?User $actor = null,
        ?string $projectId = null,
    ): CreditLedger {
        if ($amount <= 0) {
            throw new RuntimeException('Ù…Ù‚Ø¯Ø§Ø± Ø§Ø¹ØªØ¨Ø§Ø± Ø¨Ø§ÛŒØ¯ Ù…Ø«Ø¨Øª Ø¨Ø§Ø´Ø¯.');
        }

        return DB::transaction(function () use ($organization, $amount, $reason, $idempotencyKey, $refs, $actor, $projectId) {
            if ($idempotencyKey) {
                $existing = CreditLedger::where('organization_id', $organization->id)
                    ->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $org = Organization::query()->lockForUpdate()->findOrFail($organization->id);

            if ((int) $org->credit_balance < $amount) {
                throw new RuntimeException('Ø§Ø¹ØªØ¨Ø§Ø± Ú©Ø§ÙÛŒ Ù†ÛŒØ³Øª. Ù„Ø·ÙØ§Ù‹ Ú©ÛŒÙ Ù¾ÙˆÙ„ Ø±Ø§ Ø´Ø§Ø±Ú˜ Ú©Ù†ÛŒØ¯.');
            }

            $org->credit_balance = (int) $org->credit_balance - $amount;
            $org->save();

            UsageEvent::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'category' => $reason,
                'reference_type' => $refs['type'] ?? null,
                'reference_id' => $refs['id'] ?? null,
                'credits' => $amount,
                'created_at' => now(),
            ]);

            return CreditLedger::create([
                'organization_id' => $org->id,
                'project_id' => $projectId,
                'type' => 'capture',
                'amount' => -$amount,
                'balance_after' => $org->credit_balance,
                'reason' => $reason,
                'reference_type' => $refs['type'] ?? null,
                'reference_id' => $refs['id'] ?? null,
                'created_by' => $actor?->id,
                'idempotency_key' => $idempotencyKey,
                'created_at' => now(),
            ]);
        });
    }

    public function adjust(Organization $organization, int $delta, string $reason, User $actor): CreditLedger
    {
        return DB::transaction(function () use ($organization, $delta, $reason, $actor) {
            $org = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $org->credit_balance = max(0, (int) $org->credit_balance + $delta);
            $org->save();

            return CreditLedger::create([
                'organization_id' => $org->id,
                'type' => 'adjustment',
                'amount' => $delta,
                'balance_after' => $org->credit_balance,
                'reason' => $reason,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Settle a paid invoice: activate subscription and/or top up credits.
     */
    public function settleInvoice(Invoice $invoice, ?User $actor = null): void
    {
        if ($invoice->status === InvoiceStatus::Paid->value) {
            return;
        }

        DB::transaction(function () use ($invoice, $actor) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status === InvoiceStatus::Paid->value) {
                return;
            }

            $meta = $locked->meta ?? [];
            $org = Organization::query()->findOrFail($locked->organization_id);

            if (! empty($meta['credits'])) {
                $this->grant(
                    $org,
                    (int) $meta['credits'],
                    'Ø´Ø§Ø±Ú˜ Ø§Ø¹ØªØ¨Ø§Ø± Ú©ÛŒÙ Ù¾ÙˆÙ„',
                    'invoice:'.$locked->id,
                    ['type' => 'invoice', 'id' => $locked->id],
                    $actor,
                    $locked->project_id,
                );
            }

            if (! empty($meta['plan_id'])) {
                $plan = Plan::find($meta['plan_id']);
                if ($plan) {
                    Subscription::query()
                        ->where('organization_id', $org->id)
                        ->where('status', 'active')
                        ->update(['status' => 'superseded']);

                    $endsAt = $plan->period === 'yearly' ? now()->addYear() : now()->addMonth();

                    Subscription::create([
                        'organization_id' => $org->id,
                        'plan_id' => $plan->id,
                        'status' => 'active',
                        'starts_at' => now(),
                        'ends_at' => $endsAt,
                        'auto_renew' => false,
                    ]);

                    $org->update(['plan_key' => $plan->key]);
                }
            }

            $locked->update([
                'status' => InvoiceStatus::Paid->value,
                'paid_at' => now(),
            ]);

            AuditLog::record('invoice.paid', [
                'organization_id' => $locked->organization_id,
                'subject_type' => 'invoice',
                'subject_id' => $locked->id,
                'after' => ['amount' => $locked->total_toman],
            ]);

            OutboxEvent::record('invoice.paid', [
                'invoice_id' => $locked->id,
                'organization_id' => $locked->organization_id,
                'amount' => $locked->total_toman,
            ], 'invoice', $locked->id);
        });
    }
}
