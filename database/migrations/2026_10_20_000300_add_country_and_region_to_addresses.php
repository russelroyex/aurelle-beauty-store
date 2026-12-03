<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Addresses and orders anywhere, not only in the UAE: a country (ISO code, "AE" for everything
 * saved so far) and a state/region typed by the customer. The emirate stays for UAE addresses
 * (shipping rates and couriers use it) and is empty elsewhere.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('country', 2)->default('AE')->after('phone');
            $table->string('region', 100)->nullable()->after('country');
            $table->string('emirate', 30)->nullable()->change();
        });
        // Orders already keep a country (ship_country, "AE" so far).
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'ship_country')) {
                $table->string('ship_country', 2)->default('AE')->after('ship_phone');
            }
            $table->string('ship_region', 100)->nullable()->after('ship_country');
            $table->string('ship_emirate', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn(['country', 'region']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('ship_region');
        });
    }
};
