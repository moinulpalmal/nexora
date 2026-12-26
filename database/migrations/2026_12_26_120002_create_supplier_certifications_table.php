<?php

use App\Models\ProjectManagement\Certification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A certification a supplier holds (owner, 2026-12-26): a catalogue
 * {@see Certification} plus its certificate
 * number, issue and expiry dates and remarks. A row is part of its supplier —
 * `supplier_id` cascades, and it is audited on the supplier, not on itself
 * (ARCHITECTURE.md §9.3) — while `certification_id` restricts, so a
 * certification a supplier holds cannot be deleted (§9.14). A row is removed,
 * not retired: no `status` column, no soft deletes. A supplier holds a given
 * certification at most once.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('supplier_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certification_id')->constrained('certifications')->restrictOnDelete();
            $table->string('certificate_no', 100)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('remarks', 500)->nullable();
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'certification_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_certifications');
    }
};
