<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A product can show several labels ("New" + "Hot"…): the single label becomes a list. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('labels')->nullable()->after('label');
        });
        DB::table('products')->whereNotNull('label')->orderBy('id')->each(function ($row) {
            DB::table('products')->where('id', $row->id)->update(['labels' => json_encode([$row->label])]);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('label', 20)->nullable()->after('specifications');
        });
        DB::table('products')->whereNotNull('labels')->orderBy('id')->each(function ($row) {
            DB::table('products')->where('id', $row->id)->update(['label' => json_decode($row->labels, true)[0] ?? null]);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('labels');
        });
    }
};
