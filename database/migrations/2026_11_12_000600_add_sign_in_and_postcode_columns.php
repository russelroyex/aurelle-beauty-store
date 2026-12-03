<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign in with Google / Apple, saved Stripe cards, and the postcode the design's address
 * forms ask for (UPS rates need it in many countries).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique()->after('email');
            $table->string('apple_id', 64)->nullable()->unique()->after('google_id');
            $table->string('stripe_customer_id', 64)->nullable()->after('apple_id');
            $table->date('birthday')->nullable()->after('phone');
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('postcode', 20)->nullable()->after('city');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('ship_postcode', 20)->nullable()->after('ship_city');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('ship_postcode'));
        Schema::table('customer_addresses', fn (Blueprint $table) => $table->dropColumn('postcode'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['google_id', 'apple_id', 'stripe_customer_id', 'birthday']));
    }
};
