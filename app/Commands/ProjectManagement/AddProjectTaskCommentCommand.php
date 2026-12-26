<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Add an ordinary comment to a task's thread, with optional files (owner,
 * 2026-12-26). Open to the project's manager or any **active** member of its
 * team ({@see ProjectTaskGuard::teamBlocker()}; a super admin may always), and
 * only while the project is open to writes. **Not audited** — ordinary
 * conversation is the unaudited record itself (ARCHITECTURE.md §9.3).
 */
class AddProjectTaskCommentCommand
{
    public function __construct(
        private readonly ProjectTaskCommentRepository $comments,
        private readonly ProjectTaskGuard $guard,
        private readonly ProjectFileStorage $storage,
    ) {}

    /**
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(ProjectTask $task, ?string $body, array $uploads, ?User $actor): CommandResult
    {
        $project = $task->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->teamBlocker($project, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        if (($body === null || trim($body) === '') && $uploads === []) {
            return CommandResult::refused(__('Write something or attach a file.'));
        }

        $stored = [];

        try {
            DB::transaction(function () use ($task, $body, $uploads, &$stored): void {
                $comment = $this->comments->create($task, ProjectTaskCommentKind::Comment, $body);

                foreach ($uploads as $upload) {
                    $meta = $this->storage->store($upload, ProjectFileStorage::TASK_COMMENTS_DIRECTORY);
                    $stored[] = $meta['path'];

                    $this->comments->attachFile($comment, $meta['original_name'], $meta['path'], $meta['mime'], $meta['size']);
                }
            });
        } catch (Throwable $exception) {
            $this->storage->delete($stored);

            throw $exception;
        }

        return CommandResult::ok($task);
    }
}
