<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_audits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('status', 20)->default('queued'); // queued|running|completed|failed
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedInteger('pages_crawled')->default(0);
            $table->unsignedInteger('issues_found')->default(0);
            $table->json('summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });

        Schema::create('seo_pages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('audit_id')->constrained('seo_audits')->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('h1_count')->default(0);
            $table->unsignedSmallInteger('images_count')->default(0);
            $table->unsignedSmallInteger('images_missing_alt')->default(0);
            $table->unsignedSmallInteger('internal_links')->default(0);
            $table->unsignedSmallInteger('external_links')->default(0);
            $table->json('headings')->nullable();
            $table->json('schema_types')->nullable();
            $table->timestamps();

            $table->index(['audit_id', 'score']);
        });

        Schema::create('seo_findings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('audit_id')->nullable()->constrained('seo_audits')->nullOnDelete();
            $table->foreignUlid('page_id')->nullable()->constrained('seo_pages')->nullOnDelete();
            $table->string('category', 30); // technical|content|performance|index
            $table->string('severity', 20); // critical|high|medium|low|info
            $table->string('title');
            $table->string('page', 2048)->nullable();
            $table->text('evidence')->nullable();
            $table->text('recommendation')->nullable();
            $table->unsignedTinyInteger('impact')->default(3);
            $table->unsignedTinyInteger('effort')->default(3);
            $table->string('status', 20)->default('open'); // open|fixing|fixed|ignored
            $table->string('fix_type', 40)->nullable();
            $table->json('fix_payload')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status', 'severity']);
            $table->index(['audit_id', 'status']);
        });

        Schema::create('seo_fixes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('finding_id')->nullable()->constrained('seo_findings')->nullOnDelete();
            $table->foreignUlid('approval_id')->nullable()->constrained('approvals')->nullOnDelete();
            $table->string('type', 40);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('status', 20)->default('pending'); // pending|applied|failed|rolled_back
            $table->text('error')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('seo_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('fix_id')->nullable()->constrained('seo_fixes')->nullOnDelete();
            $table->string('target', 2048);
            $table->string('field', 60);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->json('diff')->nullable();
            $table->string('status', 20)->default('applied');
            $table->timestamp('reverted_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });

        Schema::create('keyword_clusters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('intent', 30)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_volume')->default(0);
            $table->timestamps();

            $table->index(['project_id']);
        });

        Schema::create('keywords', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('cluster_id')->nullable()->constrained('keyword_clusters')->nullOnDelete();
            $table->string('keyword');
            $table->string('intent', 30)->default('informational'); // informational|commercial|transactional|navigational
            $table->unsignedInteger('volume')->default(0);
            $table->unsignedTinyInteger('difficulty')->default(0);
            $table->unsignedTinyInteger('opportunity')->default(0);
            $table->decimal('cpc', 10, 2)->default(0);
            $table->string('source', 40)->default('suggest'); // suggest|gsc|site_search|competitor|manual
            $table->unsignedSmallInteger('position')->nullable();
            $table->string('status', 20)->default('new'); // new|planned|in_content|published|ignored
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'keyword']);
            $table->index(['project_id', 'opportunity']);
        });

        Schema::create('keyword_sources', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('keyword_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40);
            $table->string('reference', 255)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('competitors', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('domain');
            $table->string('name')->nullable();
            $table->unsignedTinyInteger('authority')->default(0);
            $table->unsignedInteger('shared_keywords')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'domain']);
        });

        Schema::create('gsc_properties', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('property');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'property']);
        });

        Schema::create('gsc_metrics', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained('gsc_properties')->cascadeOnDelete();
            $table->date('date');
            $table->string('query')->nullable();
            $table->string('page', 2048)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('country', 10)->nullable();
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('ctr', 6, 4)->default(0);
            $table->decimal('position', 6, 2)->default(0);
            $table->timestamps();

            $table->index(['property_id', 'date']);
            $table->index(['property_id', 'query']);
        });

        Schema::create('content_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('keyword_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->string('type', 30)->default('article'); // article|page|social|video|email
            $table->string('status', 30)->default('suggested'); // suggested|in_progress|review|approved|published|archived
            $table->longText('brief')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('sources')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['project_id', 'type']);
        });

        Schema::create('content_refreshes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('content_item_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();
        });

        Schema::create('rank_snapshots', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('keyword_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('position')->nullable();
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();

            $table->unique(['keyword_id', 'date']);
            $table->index(['project_id', 'date']);
        });

        Schema::create('site_checks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->string('type', 40); // technical|performance|mobile|security|seo
            $table->string('status', 20)->default('queued');
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('results')->nullable();
            $table->json('issues')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'type', 'created_at']);
        });

        Schema::create('core_web_vitals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('strategy', 20)->default('mobile');
            $table->decimal('lcp', 8, 2)->nullable();
            $table->decimal('cls', 8, 4)->nullable();
            $table->decimal('inp', 8, 2)->nullable();
            $table->decimal('fcp', 8, 2)->nullable();
            $table->decimal('ttfb', 8, 2)->nullable();
            $table->unsignedTinyInteger('performance_score')->default(0);
            $table->json('raw')->nullable();
            $table->timestamp('measured_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_seo', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id', 80)->nullable();
            $table->string('name');
            $table->string('url', 2048)->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->unsignedTinyInteger('images_count')->default(0);
            $table->unsignedTinyInteger('images_missing_alt')->default(0);
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('issues')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'score']);
        });

        Schema::create('meta_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('url', 2048);
            $table->string('field', 60);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('status', 20)->default('pending'); // pending|applied|reverted|failed
            $table->foreignUlid('approval_id')->nullable()->constrained('approvals')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('indexnow_submissions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->text('urls');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('monitor_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('workspace', 30)->default('optimize');
            $table->string('type', 40);
            $table->string('severity', 20)->default('info');
            $table->string('title');
            $table->text('detail')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
            $table->index(['site_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_events');
        Schema::dropIfExists('indexnow_submissions');
        Schema::dropIfExists('meta_changes');
        Schema::dropIfExists('product_seo');
        Schema::dropIfExists('core_web_vitals');
        Schema::dropIfExists('site_checks');
        Schema::dropIfExists('rank_snapshots');
        Schema::dropIfExists('content_refreshes');
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('gsc_metrics');
        Schema::dropIfExists('gsc_properties');
        Schema::dropIfExists('competitors');
        Schema::dropIfExists('keyword_sources');
        Schema::dropIfExists('keywords');
        Schema::dropIfExists('keyword_clusters');
        Schema::dropIfExists('seo_changes');
        Schema::dropIfExists('seo_fixes');
        Schema::dropIfExists('seo_findings');
        Schema::dropIfExists('seo_pages');
        Schema::dropIfExists('seo_audits');
    }
};
