<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The files attached to a task thread entry (owner, 2026-12-26): images, PDF
 * and DOCX, kept on the private `local` disk under a random name, shaped on
 * `tender_document_files`. A file is part of its comment, so
 * `project_task_comment_id` cascades; the stored bytes are removed by
 * `ProjectFileStorage`, which the database cannot do. Reading one is not
 * audited (§9.3) — task attachments are working files, not the confidential
 * tender papers.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_task_comment_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_task_comment_id')->constrained('project_task_comments')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('path', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->foreignId('inserted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('project_task_comment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_task_comment_files');
    }
};
