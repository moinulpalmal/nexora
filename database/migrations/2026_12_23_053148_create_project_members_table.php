<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project members — the employees on a project's team, under its manager
 * (owner, 2026-12-23). Company-scoped (ARCHITECTURE.md §9.10).
 *
 * A member row is *part of* its project, so `project_id` cascades and owes no
 * deletion guard (§9.14); the employee is master data the row points at, so
 * `employee_id` restricts and `EmployeeDeletionGuard` says so in words. An
 * employee is on a project once, whatever their role: the unique index is the
 * backstop for the command's own check. A member is added and removed, never
 * restored, so there is no status and no soft delete.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('role', 100);
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'employee_id']);
            $table->index('employee_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_members');
    }
};
