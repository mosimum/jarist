<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Care ----------
        Schema::create('care_checks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40); // uptime|ssl|backup|security|update|performance
            $table->string('status', 20)->default('ok'); // ok|warning|critical|unknown
            $table->string('message', 500)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'type', 'checked_at']);
        });

        Schema::create('care_incidents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('severity', 20)->default('medium'); // critical|high|medium|low
            $table->string('status', 30)->default('open'); // open|diagnosing|awaiting_approval|resolved
            $table->text('diagnosis')->nullable();
            $table->json('evidence')->nullable();
            $table->text('action')->nullable();
            $table->string('risk', 20)->default('low');
            $table->boolean('rollback_available')->default(true);
            $table->foreignUlid('approval_id')->nullable()->constrained('approvals')->nullOnDelete();
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status', 'created_at']);
            $table->index(['site_id', 'status']);
        });

        Schema::create('care_actions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('incident_id')->nullable()->constrained('care_incidents')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable();
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('workspace', 40);
            $table->string('service', 80);
            $table->string('status', 20)->default('success');
            $table->integer('duration_ms')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('performed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'workspace', 'created_at']);
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('disk_path')->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'created_at']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('subject');
            $table->string('category', 40)->default('general'); // general|technical|billing|payment_receipt|incident
            $table->string('priority', 20)->default('normal'); // low|normal|high|urgent
            $table->string('status', 20)->default('open'); // open|pending|answered|resolved|closed
            $table->string('sla', 30)->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20)->default('customer'); // customer|support|system
            $table->text('body');
            $table->json('attachments')->nullable();
            $table->timestamps();
        });

        // ---------- Branding / Content / Media ----------
        Schema::create('brand_kits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('draft'); // draft|approved|archived
            $table->string('tagline')->nullable();
            $table->text('positioning')->nullable();
            $table->text('voice')->nullable();
            $table->json('palette')->nullable();
            $table->json('typography')->nullable();
            $table->json('logo_variants')->nullable();
            $table->json('audience')->nullable();
            $table->json('values')->nullable();
            $table->json('guidelines')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 30)->default('image'); // image|video|audio|document
            $table->string('title');
            $table->string('disk_path');
            $table->string('mime', 80)->nullable();
            $table->bigInteger('size_bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('hash', 64)->nullable()->index();
            $table->json('tags')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'type', 'created_at']);
        });

        Schema::create('media_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('type', 30); // image|video|audio|edit
            $table->string('status', 20)->default('queued');
            $table->text('prompt')->nullable();
            $table->json('params')->nullable();
            $table->foreignUlid('asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('content_calendar', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('content_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('channel', 30)->default('blog'); // blog|instagram|telegram|linkedin|email
            $table->date('scheduled_for');
            $table->string('status', 20)->default('planned');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'scheduled_for']);
        });

        // ---------- Web design ----------
        Schema::create('web_projects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 30)->default('brief'); // brief|sitemap|wireframe|design|staging|published
            $table->text('brief')->nullable();
            $table->json('sitemap')->nullable();
            $table->json('style_options')->nullable();
            $table->string('staging_url', 2048)->nullable();
            $table->string('published_url', 2048)->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('web_pages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('web_project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('status', 20)->default('draft'); // draft|review|approved|published
            $table->longText('content')->nullable();
            $table->json('blocks')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['web_project_id', 'slug']);
        });

        // ---------- Marketing ----------
        Schema::create('campaigns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('objective')->nullable();
            $table->string('status', 20)->default('planned'); // planned|active|paused|completed
            $table->bigInteger('budget_toman')->default(0);
            $table->json('channels')->nullable();
            $table->json('audience')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->json('plan')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('campaign_assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // copy|image|video|landing|email
            $table->string('title');
            $table->longText('content')->nullable();
            $table->foreignUlid('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('campaign_metrics', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('channel', 40)->nullable();
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('leads')->default(0);
            $table->unsignedInteger('conversions')->default(0);
            $table->bigInteger('spend_toman')->default(0);
            $table->bigInteger('revenue_toman')->default(0);
            $table->timestamps();

            $table->unique(['campaign_id', 'date', 'channel']);
        });

        // ---------- Workflow ----------
        Schema::create('workflow_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('category', 40)->default('general');
            $table->text('description')->nullable();
            $table->json('definition');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflows', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('template_id')->nullable()->constrained('workflow_templates')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('scope', 20)->default('account'); // account|project
            $table->string('status', 20)->default('draft'); // draft|active|paused|archived
            $table->string('trigger_type', 40)->default('manual'); // manual|schedule|event|webhook
            $table->json('trigger_config')->nullable();
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('workflow_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('workflow_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->json('definition');
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workflow_id', 'version']);
        });

        Schema::create('workflow_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('workflow_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('queued'); // queued|running|completed|failed|cancelled
            $table->string('trigger', 40)->default('manual');
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'created_at']);
        });

        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('workflow_runs')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('type', 40);
            $table->string('name');
            $table->string('status', 20)->default('pending');
            $table->json('config')->nullable();
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['run_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflow_runs');
        Schema::dropIfExists('workflow_versions');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('workflow_templates');
        Schema::dropIfExists('campaign_metrics');
        Schema::dropIfExists('campaign_assets');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('web_pages');
        Schema::dropIfExists('web_projects');
        Schema::dropIfExists('content_calendar');
        Schema::dropIfExists('media_jobs');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('brand_kits');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('service_logs');
        Schema::dropIfExists('care_actions');
        Schema::dropIfExists('care_incidents');
        Schema::dropIfExists('care_checks');
    }
};
