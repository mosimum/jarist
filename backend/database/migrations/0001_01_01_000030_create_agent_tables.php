<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_threads', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('workspace', 40)->default('general'); // seo|optimize|care|content|branding|web|marketing|workflow|general
            $table->string('mode', 30)->default('agent'); // ask|agent|plan
            $table->string('title');
            $table->boolean('pinned')->default(false);
            $table->boolean('archived')->default(false);
            $table->json('meta')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'project_id', 'updated_at']);
            $table->index(['user_id', 'archived']);
        });

        Schema::create('agent_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('thread_id')->constrained('agent_threads')->cascadeOnDelete();
            $table->string('role', 20); // user|agent|system|tool
            $table->longText('content');
            $table->json('sources')->nullable();
            $table->json('attachments')->nullable();
            $table->string('status', 20)->default('complete'); // streaming|complete|failed
            $table->foreignUlid('run_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['thread_id', 'created_at']);
        });

        Schema::create('agent_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('thread_id')->nullable()->constrained('agent_threads')->nullOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('workspace', 40);
            $table->string('title');
            $table->string('status', 30)->default('queued'); // queued|running|awaiting_approval|completed|failed|cancelled
            $table->unsignedTinyInteger('progress')->default(0);
            $table->bigInteger('estimated_credits')->default(0);
            $table->bigInteger('cost_credits')->default(0);
            $table->string('idempotency_key', 80)->nullable();
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['project_id', 'created_at']);
            $table->unique(['organization_id', 'idempotency_key']);
        });

        Schema::create('run_steps', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('agent_runs')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title');
            $table->text('detail')->nullable();
            $table->string('status', 20)->default('pending'); // pending|running|done|failed|skipped
            $table->unsignedInteger('duration_ms')->nullable();
            $table->bigInteger('cost_credits')->default(0);
            $table->json('meta')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['run_id', 'position']);
        });

        Schema::create('tool_calls', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('agent_runs')->cascadeOnDelete();
            $table->foreignUlid('step_id')->nullable()->constrained('run_steps')->nullOnDelete();
            $table->string('tool_key', 80);
            $table->json('arguments')->nullable();
            $table->json('result')->nullable();
            $table->string('status', 20)->default('pending'); // pending|running|done|failed|denied
            $table->string('risk', 20)->default('low');
            $table->integer('duration_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('workspace', 40);
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('reason')->nullable();
            $table->string('risk', 20)->default('low'); // low|medium|high
            $table->bigInteger('credits')->default(0);
            $table->json('permissions')->nullable();
            $table->boolean('rollback_available')->default(true);
            $table->string('status', 20)->default('pending'); // pending|approved|rejected|expired
            $table->text('evidence')->nullable();
            $table->json('payload')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['project_id', 'status']);
        });

        Schema::create('artifacts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('type', 40); // report|article|image|video|document|workflow|brand_kit|page
            $table->string('title');
            $table->string('disk_path')->nullable();
            $table->longText('content')->nullable();
            $table->json('meta')->nullable();
            $table->string('status', 20)->default('ready');
            $table->timestamps();

            $table->index(['organization_id', 'type', 'created_at']);
            $table->index(['project_id', 'type']);
        });

        Schema::create('agent_memories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scope', 30)->default('project'); // account|project
            $table->string('key', 80);
            $table->text('content');
            $table->json('embedding')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'project_id', 'key']);
        });

        Schema::create('model_usage', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('provider', 40);
            $table->string('model', 80);
            $table->string('purpose', 40)->default('agent');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->bigInteger('cost_toman')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('status', 20)->default('success');
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
            $table->index(['provider', 'model']);
        });

        Schema::create('tool_registry', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('workspace', 40);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('permission', 80)->nullable();
            $table->string('risk', 20)->default('low');
            $table->boolean('requires_approval')->default(false);
            $table->boolean('supports_rollback')->default(false);
            $table->integer('estimated_credits')->default(1);
            $table->json('schema')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['workspace', 'enabled']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('action_url')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->string('template', 60)->nullable();
            $table->text('message')->nullable();
            $table->string('provider', 30)->default('faraz');
            $table->string('status', 20)->default('pending');
            $table->string('provider_message_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['phone', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('tool_registry');
        Schema::dropIfExists('model_usage');
        Schema::dropIfExists('agent_memories');
        Schema::dropIfExists('artifacts');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('tool_calls');
        Schema::dropIfExists('run_steps');
        Schema::dropIfExists('agent_runs');
        Schema::dropIfExists('agent_messages');
        Schema::dropIfExists('agent_threads');
    }
};
