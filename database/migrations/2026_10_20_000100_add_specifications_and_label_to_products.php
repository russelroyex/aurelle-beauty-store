<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products: a list of specifications (label + value in each language; some shown beside the
 * price as key specs) and a label shown on the product ("New", "Sale", "Hot"… or custom text).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('specifications')->nullable()->after('delivery_returns');
            $table->string('label', 20)->nullable()->after('specifications');   // new | sale | hot | best_seller | limited | custom
            $table->json('label_text')->nullable()->after('label');           // custom wording {"en": …, "ar": …}
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['specifications', 'label', 'label_text']);
        });
    }
};
