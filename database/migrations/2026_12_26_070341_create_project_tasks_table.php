<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project tasks — one piece of work a project manager assigns to a team
 * member, with a deadline (owner, 2026-12-26). Company-scoped, restorable
 * (ARCHITECTURE.md §9.10).
 *
 * A task is *part of* its project, so `project_id` cascades and owes no
 * deletion guard (§9.14). `project_member_id` is the **live** assignment and
 * restricts — a member cannot be deleted while assigned open tasks, and an
 * inactivated member keeps naming their completed ones. `assignee_employee_id`
 * is the durable record of who did the work: copied from the member at write
 * time, never null, and restricts on its own account (`EmployeeDeletionGuard`
 * already blocks deleting an employee on any team).
 *
 * `stage` is stamped from the project's stage when the task is created, never
 * edited: it is what `ProjectTaskGateGuard` counts against `ProjectStage::rank()`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_member_id')->nullable()->constrained('project_members')->nullOnDelete();
            $table->foreignId('assignee_employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->date('deadline');
            $table->string('stage', 20);
            $table->string('status', 20)->default('pending');
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'stage', 'status']);
            $table->index('project_member_id');
            $table->index('assignee_employee_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_tasks');
    }
};
