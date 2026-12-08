<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('driver', 30)->default('openai'); // openai|anthropic|custom
            $table->string('base_url');
            $table->text('api_key')->nullable();
            $table->json('headers')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->json('meta')->nullable();
            $table->string('test_status', 20)->nullable();
            $table->text('test_message')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_models', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_key');
            $table->string('name');
            $table->json('capabilities')->nullable(); // text,image,video,embedding,moderation
            $table->unsignedInteger('context_window')->nullable();
            $table->unsignedInteger('max_output_tokens')->nullable();
            $table->decimal('input_price', 12, 6)->default(0); // USD per 1M input tokens
            $table->decimal('output_price', 12, 6)->default(0); // USD per 1M output tokens
            $table->boolean('is_free')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->json('meta')->nullable();
            $table->string('test_status', 20)->nullable();
            $table->text('test_message')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'model_key']);
            $table->index(['is_active', 'is_free']);
        });

        Schema::create('ai_routing_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('purpose', 60);
            $table->string('name');
            $table->foreignUlid('model_id')->constrained('ai_models')->cascadeOnDelete();
            $table->json('fallback_model_ids')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_free_only')->default(false);
            $table->bigInteger('max_cost_toman')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['purpose', 'is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_routing_rules');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};
