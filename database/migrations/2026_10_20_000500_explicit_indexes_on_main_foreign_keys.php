<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Explicit indexes on the busiest foreign key columns, so they are declared in the migrations
 * and not only implied by MySQL's automatic foreign-key indexes. A column that already has an
 * index starting with it is skipped (2026_10_20_000400 covers every other foreign key).
 */
return new class extends Migration
{
    private const COLUMNS = [
        'order_items' => ['order_id', 'product_variant_id'],
        'product_variants' => ['product_id'],
        'inventory_movements' => ['product_variant_id', 'admin_id', 'order_id'],
        'product_reviews' => ['product_id', 'user_id', 'order_id'],
        'payments' => ['order_id'],
        'fulfillment_items' => ['fulfillment_id'],
        'refund_items' => ['refund_id'],
        'discount_usages' => ['discount_id'],
        'return_items' => ['return_request_id'],
        'cart_items' => ['cart_id', 'product_variant_id'],
        'customer_addresses' => ['user_id'],
        'wishlist_items' => ['user_id', 'product_id'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $indexed = collect(Schema::getIndexes($table))->map(fn ($index) => $index['columns'][0] ?? null)->all();
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column) && ! in_array($column, $indexed, true)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($column));
                    $indexed[] = $column;
                }
            }
        }
    }

    public function down(): void
    {
        // Indexes are harmless to keep.
    }
};
