<?php

declare(strict_types=1);

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\AddProjectTaskCommentCommand;
use App\Commands\ProjectManagement\DeleteProjectTaskCommentCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\ProjectTaskCommentRequest;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectTaskCommentController extends Controller
{
    use RespondsWithCommandResult;

    public function store(ProjectTaskCommentRequest $request, Project $project, ProjectTask $task, AddProjectTaskCommentCommand $add): RedirectResponse
    {
        return $this->respond($add->handle($task, $request->body(), $request->files(), $request->user()), __('Comment added.'));
    }

    public function destroy(Request $request, Project $project, ProjectTask $task, ProjectTaskComment $comment, DeleteProjectTaskCommentCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($comment, $request->user()), __('Comment deleted.'));
    }

    /**
     * Open a thread attachment in the viewer — an image or a PDF, shown
     * inline. A DOCX is refused (the viewer offers a download instead).
     * **Not audited** (owner, 2026-12-26): a task attachment is a working
     * file, not a confidential tender paper — the one read the application
     * audits stays the tender document's.
     */
    public function showFile(Project $project, ProjectTask $task, ProjectTaskComment $comment, ProjectTaskCommentFile $file, ProjectFileStorage $storage): StreamedResponse
    {
        abort_unless($file->isViewable(), 415, __('This type of file cannot be shown in the browser. Download it instead.'));

        return $storage->response($file->path, $file->original_name, $file->mime, inline: true);
    }

    public function downloadFile(Project $project, ProjectTask $task, ProjectTaskComment $comment, ProjectTaskCommentFile $file, ProjectFileStorage $storage): StreamedResponse
    {
        return $storage->response($file->path, $file->original_name, $file->mime, inline: false);
    }
}
