<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('tool', 40)->nullable(); // null = account plan
            $table->text('description')->nullable();
            $table->bigInteger('price_toman')->default(0);
            $table->string('period', 20)->default('monthly'); // monthly|yearly|project
            $table->integer('credits')->default(0);
            $table->json('features')->nullable();
            $table->json('limits')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('plan_id')->constrained();
            $table->string('status', 20)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('entitlements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 80);
            $table->string('value')->nullable();
            $table->bigInteger('limit_value')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'feature']);
        });

        Schema::create('credit_ledger', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // grant|reserve|capture|release|refund|adjustment
            $table->bigInteger('amount'); // signed
            $table->bigInteger('balance_after')->nullable();
            $table->string('reason', 120);
            $table->string('reference_type', 60)->nullable();
            $table->string('reference_id', 40)->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 80)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'created_at']);
            $table->index(['project_id', 'created_at']);
            $table->unique(['organization_id', 'idempotency_key']);
        });

        Schema::create('credit_reservations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('held'); // held|captured|released
            $table->bigInteger('amount');
            $table->string('idempotency_key', 80);
            $table->string('reason', 120);
            $table->timestamps();

            $table->unique(['organization_id', 'idempotency_key']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('usage_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 40);
            $table->string('reference_type', 60)->nullable();
            $table->string('reference_id', 40)->nullable();
            $table->bigInteger('credits')->default(0);
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'created_at']);
            $table->index(['category', 'created_at']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('title');
            $table->bigInteger('amount_toman');
            $table->bigInteger('discount_toman')->default(0);
            $table->bigInteger('total_toman')->default(0);
            $table->string('status', 20)->default('open'); // open|paid|cancelled|expired|refunded
            $table->string('source', 30)->default('subscription'); // subscription|topup|custom
            $table->string('payment_reference', 40)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->integer('quantity')->default(1);
            $table->bigInteger('unit_price_toman');
            $table->bigInteger('total_toman');
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 30)->default('zarinpal');
            $table->string('authority')->unique();
            $table->bigInteger('amount_toman');
            $table->string('status', 20)->default('pending'); // pending|paid|failed|cancelled|refunded
            $table->string('ref_id', 60)->nullable();
            $table->string('card_pan', 30)->nullable();
            $table->bigInteger('fee_toman')->default(0);
            $table->text('raw')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status']);
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('payment_cards', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('label');
            $table->text('number');
            $table->string('holder_name');
            $table->string('bank_name', 60)->nullable();
            $table->string('sheba', 40)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_path');
            $table->string('file_hash', 64)->index();
            $table->bigInteger('claimed_amount_toman');
            $table->string('reference', 60)->nullable();
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->unique(['invoice_id', 'file_hash']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('payment_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount_toman');
            $table->string('status', 20)->default('pending');
            $table->string('reason', 255);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('discount_codes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('type', 20)->default('percent'); // percent|fixed
            $table->bigInteger('value');
            $table->bigInteger('max_uses')->nullable();
            $table->bigInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('referred_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('status', 20)->default('pending');
            $table->bigInteger('reward_credits')->default(0);
            $table->timestamps();
        });

        Schema::create('reconciliation_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('gateway', 30)->default('zarinpal');
            $table->string('status', 20)->default('running');
            $table->unsignedInteger('checked')->default(0);
            $table->unsignedInteger('fixed')->default(0);
            $table->json('details')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_runs');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('discount_codes');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('payment_cards');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('usage_events');
        Schema::dropIfExists('credit_reservations');
        Schema::dropIfExists('credit_ledger');
        Schema::dropIfExists('entitlements');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
