<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * File a task's report: what was done, with optional files (owner,
 * 2026-12-26). Only the assignee, or the manager on their behalf
 * ({@see ProjectTaskGuard::reportBlocker()}), may file one, and only while the
 * project is open to writes. The report moves the task to `submitted`, is kept
 * as its own entry in the thread, and is recorded on the project's history.
 * The assignee's manager is told, best effort.
 */
class ReportProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskCommentRepository $comments,
        private readonly ProjectTaskGuard $guard,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
        private readonly ProjectTaskNotifier $notifier,
    ) {}

    /**
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(ProjectTask $task, ?string $body, array $uploads, ?User $actor): CommandResult
    {
        $project = $task->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->reportBlocker($project, $task, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        if (($body === null || trim($body) === '') && $uploads === []) {
            return CommandResult::refused(__('Write something or attach a file.'));
        }

        $stored = [];

        try {
            DB::transaction(function () use ($project, $task, $body, $uploads, &$stored): void {
                $comment = $this->comments->create($task, ProjectTaskCommentKind::Report, $body);

                foreach ($uploads as $upload) {
                    $meta = $this->storage->store($upload, ProjectFileStorage::TASK_COMMENTS_DIRECTORY);
                    $stored[] = $meta['path'];

                    $this->comments->attachFile($comment, $meta['original_name'], $meta['path'], $meta['mime'], $meta['size']);
                }

                $this->tasks->setStatus($task, ProjectTaskStatus::Submitted);

                $this->audits->record($project, AuditEvent::TasksChanged, [], [
                    'task' => $task->name,
                    'report_filed' => true,
                ]);
            });
        } catch (Throwable $exception) {
            $this->storage->delete($stored);

            throw $exception;
        }

        $this->notifier->submitted($task, $actor);

        return CommandResult::ok($task);
    }
}
