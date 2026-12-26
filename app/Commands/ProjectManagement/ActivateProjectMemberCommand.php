<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Bring a deactivated member of a project's team back to Active (owner,
 * 2026-12-26). The member's work from before deactivation stays where it was
 * transferred — reactivating does not pull anything back.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}).
 */
class ActivateProjectMemberCommand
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

        if ($member->isActive()) {
            return CommandResult::ok($member);
        }

        DB::transaction(function () use ($project, $member): void {
            $before = $member->auditLabel();

            $this->members->activate($member);

            $this->audits->record($project, AuditEvent::MembersChanged, ['members' => [sprintf('%s — deactivated', $before)]], ['members' => [$before]]);
        });

        return CommandResult::ok($member);
    }
}
