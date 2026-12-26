<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A task's thread (owner, 2026-12-26): ordinary comments plus the system
 * entries that make the thread trustworthy as a record — the member's report,
 * the manager's return reason and a deadline extension's reason. A row is
 * *part of* its task, so `project_task_id` cascades.
 *
 * `report`, `returned` and `extension` entries are permanent; only a `comment`
 * may be deleted (its author, or the project's manager), and that deletion is
 * written on the *project's* history rather than here (§9.3) — the thread
 * itself carries no soft delete.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->text('body')->nullable();
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('project_task_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_task_comments');
    }
};
