<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectMemberData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Add one or several employees to a project's team, each with a role on the
 * project (owner, 2026-12-23). All or nothing: one row refused and none is
 * written.
 *
 * Refused on a Completed or Cancelled project ({@see ProjectTeamGuard}), for the
 * project's own manager, for someone already on the team and for an employee
 * named twice. Whether each employee is active and in the project's company is
 * the form request's validation, not a rule of the write.
 *
 * The team is not audited row by row: one `members-changed` entry on the
 * *project* lists everyone added, so the project's History shows it
 * (ARCHITECTURE.md §9.3).
 */
class AddProjectMembersCommand
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly ProjectTeamGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<ProjectMemberData>  $rows
     */
    public function handle(Project $project, array $rows): CommandResult
    {
        $blocker = $this->guard->closedBlocker($project) ?? $this->rowsBlocker($project, $rows);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $added = DB::transaction(function () use ($project, $rows): array {
            $added = $this->members->addMany($project, $rows);

            $this->audits->record($project, AuditEvent::MembersChanged, [], [
                'members' => array_map(fn (ProjectMember $member): string => $member->auditLabel(), $added),
            ]);

            return $added;
        });

        return CommandResult::bulk(count($added), []);
    }

    /**
     * @param  list<ProjectMemberData>  $rows
     */
    private function rowsBlocker(Project $project, array $rows): ?string
    {
        $ids = array_map(fn (ProjectMemberData $row): int => $row->employee_id, $rows);

        if ($ids === []) {
            return __('Choose at least one employee to add.');
        }

        if (count($ids) !== count(array_unique($ids))) {
            return __('Each employee can be added once.');
        }

        $onTeam = $this->members->employeeIdsIn($project);

        foreach ($ids as $id) {
            $blocker = $this->guard->leaderIsNotMemberBlocker($project, $id);

            if ($blocker !== null) {
                return $blocker;
            }

            if (in_array($id, $onTeam, true)) {
                return __('Someone you chose is already on the team.');
            }
        }

        return null;
    }
}
