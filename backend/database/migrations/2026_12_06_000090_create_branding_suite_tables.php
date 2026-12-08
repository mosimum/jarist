<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brand_kits', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1);
            $table->json('profile')->nullable();
            $table->unsignedTinyInteger('completeness')->default(0);
            $table->json('sources')->nullable();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::create('brand_discoveries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 20)->default('new'); // new|existing
            $table->string('status', 24)->default('in_progress'); // in_progress|analyzing|proposals|completed|abandoned
            $table->string('question_bank_version', 16)->default('1.0');
            $table->string('current_question')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedSmallInteger('answers_count')->default(0);
            $table->json('meta')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('brand_answers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('discovery_id')->constrained('brand_discoveries')->cascadeOnDelete();
            $table->string('question_key');
            $table->string('chapter', 40)->default('business');
            $table->json('value')->nullable();
            $table->string('source', 20)->default('user'); // user|ai|imported|project|inferred
            $table->unsignedTinyInteger('confidence')->default(100);
            $table->boolean('skipped')->default(false);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['discovery_id', 'question_key']);
            $table->index(['discovery_id', 'chapter']);
        });

        Schema::create('brand_proposals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('discovery_id')->constrained('brand_discoveries')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_kit_id')->nullable()->constrained('brand_kits')->nullOnDelete();
            $table->string('element', 60);
            $table->json('options');
            $table->string('recommended_key')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending|selected|custom|rejected
            $table->json('selected_value')->nullable();
            $table->foreignUlid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['discovery_id', 'element']);
        });

        Schema::create('brand_kit_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('brand_kit_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->string('reason')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['brand_kit_id', 'version']);
        });

        Schema::create('brand_assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_kit_id')->nullable()->constrained('brand_kits')->nullOnDelete();
            $table->foreignUlid('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('type', 24)->default('file'); // logo|book|catalog|image|url|file
            $table->string('title');
            $table->text('url')->nullable();
            $table->longText('extracted_text')->nullable();
            $table->json('analysis')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'type']);
        });

        Schema::create('brand_audits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('brand_kit_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('issues')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_audits');
        Schema::dropIfExists('brand_assets');
        Schema::dropIfExists('brand_kit_versions');
        Schema::dropIfExists('brand_proposals');
        Schema::dropIfExists('brand_answers');
        Schema::dropIfExists('brand_discoveries');

        Schema::table('brand_kits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['version', 'profile', 'completeness', 'sources', 'approved_at']);
        });
    }
};
