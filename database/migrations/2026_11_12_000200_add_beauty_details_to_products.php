<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Beauty details in the product editor (shown by themes that switch on the "beauty" product
 * fields): size, product type, the skin types a product suits, and the Key ingredients,
 * Benefits and How to use texts of the product page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('size')->nullable()->after('label_text');
            $table->json('product_type')->nullable()->after('size');
            $table->json('skin_types')->nullable()->after('product_type');
            $table->json('key_ingredients')->nullable()->after('skin_types');
            $table->json('benefits')->nullable()->after('key_ingredients');
            $table->json('how_to_use')->nullable()->after('benefits');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['size', 'product_type', 'skin_types', 'key_ingredients', 'benefits', 'how_to_use']);
        });
    }
};
