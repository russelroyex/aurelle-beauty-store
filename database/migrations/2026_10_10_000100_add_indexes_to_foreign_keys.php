<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes on foreign keys that did not have one of their own.
 *
 * MySQL indexes the first column of a foreign key automatically, but a column that is only
 * the second part of a composite key, or that is looked up on its own, still needs one.
 * These are the columns the shop reads by: order lines for an order, items for a return,
 * a customer's orders, and so on.
 *
 * Safe to run on an existing shop: each index is added only when it is missing.
 */
return new class extends Migration
{
    /** table => columns that should each carry an index. */
    private const INDEXES = [
        'cart_items' => ['cart_id'],
        'order_items' => ['order_id'],
        'orders' => ['user_id'],
        'fulfillment_items' => ['fulfillment_id'],
        'refund_items' => ['refund_id'],
        'product_category' => ['category_id'],
        'inventory_movements' => ['product_variant_id'],
        'audit_logs' => ['admin_id'],
        'return_items' => ['return_request_id'],
        'discount_usages' => ['discount_id'],
        'product_reviews' => ['user_id'],
        'wishlist_items' => ['user_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column) && ! $this->hasIndex($table, $column)) {
                        $blueprint->index($column, "{$table}_{$column}_index");
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if ($this->hasIndex($table, $column)) {
                        $blueprint->dropIndex("{$table}_{$column}_index");
                    }
                }
            });
        }
    }

    private function hasIndex(string $table, string $column): bool
    {
        try {
            return Schema::hasIndex($table, "{$table}_{$column}_index");
        } catch (\Throwable) {
            return false;
        }
    }
};
