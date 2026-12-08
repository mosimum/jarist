<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brand_discoveries', function (Blueprint $table) {
            $table->string('stage', 24)->default('discovery'); // discovery|strategy|logo|visual|final|done
            $table->string('entity_type', 20)->nullable();
        });

        Schema::table('brand_kits', function (Blueprint $table) {
            $table->foreignUlid('selected_logo_asset_id')->nullable();
            $table->string('mockup_path')->nullable();
            $table->string('print_pdf_path')->nullable();
        });

        Schema::create('brand_logo_candidates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('discovery_id')->nullable()->constrained('brand_discoveries')->cascadeOnDelete();
            $table->foreignUlid('brand_kit_id')->nullable()->constrained('brand_kits')->cascadeOnDelete();
            $table->foreignUlid('asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->text('prompt')->nullable();
            $table->string('style', 60)->nullable();
            $table->string('status', 20)->default('candidate'); // candidate|selected|rejected
            $table->text('feedback')->nullable();
            $table->unsignedInteger('batch')->default(1);
            $table->integer('credit_cost')->default(0);
            $table->timestamps();

            $table->index(['brand_kit_id', 'status']);
        });

        Schema::create('brand_mockups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('base_path');
            $table->json('logo_box')->nullable(); // {x,y,w,h}
            $table->json('meta')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_mockups');
        Schema::dropIfExists('brand_logo_candidates');

        Schema::table('brand_kits', function (Blueprint $table) {
            $table->dropColumn(['selected_logo_asset_id', 'mockup_path', 'print_pdf_path']);
        });

        Schema::table('brand_discoveries', function (Blueprint $table) {
            $table->dropColumn(['stage', 'entity_type']);
        });
    }
};
