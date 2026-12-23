<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Take an employee off a project's team (owner, 2026-12-23). The row is
 * deleted; who they were and what they did on the project stays in the
 * project's history as a `members-changed` entry.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}) and while
 * the member is responsible for a tender document (owner, 2026-12-23): the
 * sentence names the table to go and fix, as a deletion guard does (§9.14), and
 * `tender_documents.project_member_id` restricts underneath. Timesheets will add
 * their own clause when they exist.
 */
class RemoveProjectMemberCommand
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly ProjectTeamGuard $guard,
        private readonly TenderDocumentRepository $documents,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectMember $member): CommandResult
    {
        $project = $member->project;
        $blocker = $this->guard->closedBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $responsibleFor = $this->documents->countForMember($member->id);

        if ($responsibleFor > 0) {
            return CommandResult::refused(trans_choice(
                'Responsible for :count tender document. Reassign it first.|Responsible for :count tender documents. Reassign them first.',
                $responsibleFor,
                ['count' => $responsibleFor],
            ));
        }

        DB::transaction(function () use ($project, $member): void {
            $label = $member->auditLabel();

            $this->members->delete($member);

            $this->audits->record($project, AuditEvent::MembersChanged, ['members' => [$label]], []);
        });

        return CommandResult::ok();
    }
}
