<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Loyalty points (Customers → Glow rewards). Every change is one row: earned on an order,
 * spent at checkout, a bonus, an admin adjustment, an expiry. The balance is the sum.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->integer('points');
            $table->string('type', 20);          // earned | spent | bonus | adjusted | expired | returned
            $table->string('note', 190)->nullable();
            $table->timestamp('available_at')->nullable();   // earned points wait out the return window
            $table->timestamps();
            $table->index(['user_id', 'available_at']);
            $table->index('order_id');
            $table->index('admin_id');
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->unsignedInteger('points_to_use')->default(0)->after('discount_code');
            $table->boolean('gift_wrap')->default(false)->after('points_to_use');
            $table->string('gift_note', 300)->nullable()->after('gift_wrap');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('points_used')->default(0)->after('discount_code');
            $table->decimal('points_total', 12, 2)->default(0)->after('points_used');
            $table->boolean('gift_wrap')->default(false)->after('customer_note');
            $table->string('gift_note', 300)->nullable()->after('gift_wrap');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['points_used', 'points_total', 'gift_wrap', 'gift_note']));
        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn(['points_to_use', 'gift_wrap', 'gift_note']));
        Schema::dropIfExists('reward_points');
    }
};
