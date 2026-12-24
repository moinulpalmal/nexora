<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Change a team member's role on the project (owner, 2026-12-23). The employee
 * is not editable: to put someone else on the team, remove and add.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}). Saving
 * the role it already has writes nothing and records nothing. The change is
 * recorded on the project, before and after ({@see AddProjectMembersCommand}).
 */
class UpdateProjectMemberCommand
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly ProjectTeamGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectMember $member, string $role): CommandResult
    {
        $project = $member->project;
        $blocker = $this->guard->closedBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        if ($member->role === $role) {
            return CommandResult::ok($member);
        }

        DB::transaction(function () use ($project, $member, $role): void {
            $before = $member->auditLabel();

            $this->members->updateRole($member, $role);

            $this->audits->record($project, AuditEvent::MembersChanged, ['members' => [$before]], ['members' => [$member->auditLabel()]]);
        });

        return CommandResult::ok($member);
    }
}
