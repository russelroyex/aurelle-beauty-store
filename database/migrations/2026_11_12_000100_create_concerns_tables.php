<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skin and hair concerns (Products → Concerns): "Shop by concern", the Shop filter and the
 * mega menu. A product can answer several concerns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concerns', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug')->unique();
            $table->json('description')->nullable();
            $table->json('ingredients')->nullable();   // key ingredients, comma-separated per language
            $table->string('icon', 40)->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();   // the panel picture
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('concern_product', function (Blueprint $table) {
            $table->foreignId('concern_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['concern_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concern_product');
        Schema::dropIfExists('concerns');
    }
};
