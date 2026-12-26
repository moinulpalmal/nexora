<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A supplier's country (owner, 2026-12-26): optional in the database — the
 * form will require it — so existing rows need no backfill. `restrictOnDelete`
 * as every other reference to the `countries` master (ARCHITECTURE.md §9.14).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('country_id')->nullable()->after('supplier_category_id')
                ->constrained('countries')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
        });
    }
};
