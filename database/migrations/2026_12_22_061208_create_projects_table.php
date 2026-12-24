<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Projects — the first Projects → Management record (owner, 2026-12-22), a
 * client project from lead to completion. Company-scoped (ARCHITECTURE.md §9.10).
 *
 * `code` is generated (`{COMPANY}-PRJ-{YYYY}-{0001}`) and unique across the
 * whole table, soft-deleted rows included, so a deleted project keeps its
 * number. The three foreign keys restrict on delete (§9.14): a client, a tender
 * type or an employee that a project still names cannot be deleted. `stage`
 * carries `ProjectStage` and is what splits the six lists, hence the
 * company-leading index. Money is `decimal(15,2)` and the currency a plain
 * ISO 4217 code taken from the countries list.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('tender_type_id')->nullable()->constrained('tender_types')->restrictOnDelete();
            $table->foreignId('manager_employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('billing_method', 30);
            $table->char('currency', 3);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('stage', 20)->default('upcoming');
            $table->char('status', 1)->default('A');
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
