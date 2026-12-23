<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tender products — the goods a project's tender asks for, one line each: a
 * Product from Projects → Settings → Products, a quantity in a Unit of Measure,
 * an optional estimated unit price in the project's currency, and free text for
 * the spec, the delivery timeline and remarks (owner, 2026-12-23).
 * Company-scoped (ARCHITECTURE.md §9.10).
 *
 * A line is *part of* its project, so `project_id` cascades and owes no deletion
 * guard (§9.14). The product and the unit are master data, so both restrict and
 * `ProductDeletionGuard` / `UnitDeletionGuard` say in words which lines still use
 * them. The same product may be listed on several lines, so there is no unique
 * key. A line is added and removed, never restored: no status, no soft delete.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tender_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('quantity', 15, 4);
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('delivery_timeline')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('project_id');
            $table->index('product_id');
            $table->index('unit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tender_products');
    }
};
