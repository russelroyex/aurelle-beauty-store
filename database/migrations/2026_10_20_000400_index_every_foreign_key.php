<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every foreign key column gets an index (joins and cascading deletes stay fast).
 *
 * MySQL creates one automatically for each foreign key; SQLite does not. This walks every
 * table, and for each single-column foreign key with no index starting with that column,
 * adds one named <table>_<column>_index — among them fulfillment_items.fulfillment_id,
 * refund_items.refund_id, discount_usages.discount_id and return_items.return_request_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->missing() as [$table, $column]) {
            Schema::table($table, fn (Blueprint $t) => $t->index($column));
        }
    }

    public function down(): void
    {
        // Indexes added here are harmless to keep; nothing to undo.
    }

    /** @return list<array{0: string, 1: string}> */
    private function missing(): array
    {
        $missing = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            $indexed = collect(Schema::getIndexes($table))->map(fn ($index) => $index['columns'][0] ?? null)->filter()->all();
            foreach (Schema::getForeignKeys($table) as $key) {
                if (count($key['columns']) === 1 && ! in_array($key['columns'][0], $indexed, true)) {
                    $missing[] = [$table, $key['columns'][0]];
                    $indexed[] = $key['columns'][0];
                }
            }
        }

        return $missing;
    }
};
