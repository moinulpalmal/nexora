<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A project member is deactivated, never deleted (owner, 2026-12-26,
 * superseding the 2026-12-23 "removed" shape): an employee's open tasks and
 * tender-document responsibilities have to transfer to someone before they
 * leave the team, which a hard delete could never guarantee once completed
 * work pointed at the row. `status` follows §9.3.1 — not a boolean — and the
 * existing unique index on `(project_id, employee_id)` already does the rest:
 * the row stays even when inactive, so re-adding the same employee is refused
 * and pointed at Activate instead, and nothing can ever point at a project
 * member row that is gone.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('project_members', function (Blueprint $table) {
            $table->char('status', 1)->default('A')->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_members', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
