<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tender documents — the checklist of papers a project's tender needs, each with
 * an upload deadline and, optionally, the team member responsible for collecting
 * and uploading it (owner, 2026-12-23). Company-scoped (ARCHITECTURE.md §9.10).
 *
 * A document is *part of* its project, so `project_id` cascades and owes no
 * deletion guard (§9.14). The responsible member is a row of the project's own
 * team, so `project_member_id` restricts: `RemoveProjectMemberCommand` says in
 * words which documents still name them. A document is added and removed, never
 * restored, so there is no status and no soft delete.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tender_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->date('upload_deadline');
            $table->foreignId('project_member_id')->nullable()->constrained('project_members')->restrictOnDelete();
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('project_id');
            $table->index('project_member_id');
            $table->index('upload_deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tender_documents');
    }
};
