<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use App\Services\ProjectManagement\TenderDocumentNotifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Deactivate an employee on a project's team (owner, 2026-12-26, superseding
 * the 2026-12-23 "removed" shape). The row is never deleted: a member is
 * deactivated so completed work always keeps its author, and the unique
 * index on `(project_id, employee_id)` still refuses the same employee being
 * added twice.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}). When
 * the member carries open tasks or is responsible for a tender document, a
 * `$successor` — another **active** member of the same team — is required,
 * and both transfer to them in the same transaction: the live assignment and
 * the durable record on an open task, and the responsibility on a tender
 * document. A completed task is never moved — its author is permanent. One
 * `members-changed` entry on the project names the whole act, and the
 * successor is told of each task handed over, and of each
 * tender document while the project is still Upcoming (§9.7).
 */
class DeactivateProjectMemberCommand
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly ProjectTeamGuard $guard,
        private readonly ProjectTaskRepository $tasks,
        private readonly TenderDocumentRepository $documents,
        private readonly AuditRecorder $audits,
        private readonly ProjectTaskNotifier $notifier,
        private readonly TenderDocumentNotifier $documentNotifier,
    ) {}

    public function handle(ProjectMember $member, ?ProjectMember $successor, ?User $actor = null): CommandResult
    {
        $project = $member->project;
        $blocker = $this->guard->closedBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $openTasks = $this->tasks->openCountForMember($member->id);
        $responsibleFor = $this->documents->countForMember($member->id);
        $transferNeeded = $openTasks > 0 || $responsibleFor > 0;

        $blocker = $this->guard->successorBlocker($project, $member, $successor, $transferNeeded, $openTasks, $responsibleFor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $movedTasks = new Collection;
        $movedDocuments = new Collection;

        DB::transaction(function () use ($project, $member, $successor, $openTasks, $responsibleFor, &$movedTasks, &$movedDocuments): void {
            $before = $member->auditLabel();
            $transferred = [];

            if ($successor !== null) {
                if ($openTasks > 0) {
                    $movedTasks = $this->tasks->reassignOpen($member->id, $successor);
                    $transferred[] = trans_choice(':count open task|:count open tasks', $openTasks, ['count' => $openTasks]);
                }

                if ($responsibleFor > 0) {
                    $movedDocuments = $this->documents->reassignResponsibility($member->id, $successor->id);
                    $transferred[] = trans_choice(':count tender document|:count tender documents', $responsibleFor, ['count' => $responsibleFor]);
                }
            }

            $this->members->deactivate($member);

            $this->audits->record($project, AuditEvent::MembersChanged, ['members' => [$before]], [
                'members' => [sprintf('%s — deactivated', $before)],
                ...($transferred !== [] ? ['transferred_to' => sprintf('%s: %s', $successor->auditLabel(), implode(', ', $transferred))] : []),
            ]);
        });

        // A deleted task moves with the rest, but nobody is told of it.
        foreach ($movedTasks->reject(fn (ProjectTask $task): bool => $task->trashed()) as $task) {
            $this->notifier->assigned($task->setRelation('project', $project)->setRelation('member', $successor), $actor);
        }

        // Only while the checklist is open: on a later stage nothing can be
        // uploaded, so a new upload deadline would be news of nothing to do.
        if ($project->stage === ProjectStage::Upcoming) {
            foreach ($movedDocuments as $document) {
                $this->documentNotifier->assigned($document->setRelation('project', $project)->setRelation('member', $successor), $actor);
            }
        }

        return CommandResult::ok();
    }
}
