<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Take an employee off a project's team (owner, 2026-12-23). The row is
 * deleted; who they were and what they did on the project stays in the
 * project's history as a `members-changed` entry.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}). Nothing
 * references a member yet, so there is no deletion guard (§9.14) — timesheets
 * will add one when they exist.
 */
class RemoveProjectMemberCommand
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly ProjectTeamGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectMember $member): CommandResult
    {
        $project = $member->project;
        $blocker = $this->guard->closedBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        DB::transaction(function () use ($project, $member): void {
            $label = $member->auditLabel();

            $this->members->delete($member);

            $this->audits->record($project, AuditEvent::MembersChanged, ['members' => [$label]], []);
        });

        return CommandResult::ok();
    }
}
