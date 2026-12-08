<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_mockup_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('type', 40)->default('stationery');
            $table->string('base_path');
            $table->json('corners')->nullable();
            $table->string('blend_mode', 20)->default('normal');
            $table->unsignedTinyInteger('opacity')->default(100);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->string('source_url', 500)->nullable();
            $table->string('license', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_mockup_templates');
    }
};
