<?php

namespace Database\Seeders\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use Illuminate\Database\Seeder;

/**
 * Gives every project with an active team member its first tasks (owner,
 * 2026-12-26) — two to four invented, organization-neutral jobs, each
 * assigned to one of the project's active members. Run it alone with
 * `php artisan db:seed --class="Database\Seeders\ProjectManagement\ProjectTaskSeeder"`;
 * `DatabaseSeeder` also calls it outside production, after the tender
 * documents and tender products.
 *
 * - **Development data, not a seeded master** (ARCHITECTURE.md §9.14): it is
 *   skipped in production by `DatabaseSeeder`, and refuses to run there when
 *   called directly.
 * - **Idempotent and additive:** only an **undeleted project with at least
 *   one active member and no task yet** is given the set, so a re-run adds
 *   nothing and never touches a list someone has already started.
 * - **Picked by the project's id**, so the same data gives the same tasks: the
 *   member and the job rotate through the project's active team. Every
 *   project gets at least one `completed` task and at least one still open,
 *   and the open ones carry a deadline already past (clamped to the
 *   project's own `start_date`/`end_date` when either is set), so the
 *   Overdue state has something to show.
 * - **A console write:** rows are inserted with an explicit company and
 *   project id, unaudited and without actor stamps (§9.3).
 */
class ProjectTaskSeeder extends Seeder
{
    /**
     * The jobs a project might need, invented and organization-neutral.
     *
     * @var list<array{name: string, description: string}>
     */
    public const array TASKS = [
        ['name' => 'Site survey', 'description' => 'Walk the site and record its current condition.'],
        ['name' => 'Draft BOQ', 'description' => 'Prepare the bill of quantities from the approved drawings.'],
        ['name' => 'Material procurement', 'description' => 'Source and order the materials for the next phase.'],
        ['name' => 'Quality inspection', 'description' => 'Check the completed work against the specification.'],
        ['name' => 'Client sign-off', 'description' => 'Walk the client through the finished work for approval.'],
        ['name' => 'Final handover', 'description' => 'Hand over documentation and keys on completion.'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Project tasks are sample data and are not seeded in production.');

            return;
        }

        $now = now();
        $insert = [];
        $projectsFilled = 0;

        Project::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereNotIn('id', ProjectTask::query()->withoutGlobalScopes()->select('project_id'))
            ->orderBy('id')
            ->each(function (Project $project) use ($now, &$insert, &$projectsFilled): void {
                $members = ProjectMember::query()
                    ->withoutGlobalScopes()
                    ->where('project_id', $project->id)
                    ->where('status', RecordStatus::Active->value)
                    ->orderBy('id')
                    ->get(['id', 'employee_id']);

                if ($members->isEmpty()) {
                    return;
                }

                $count = 2 + $project->id % 3;
                $today = $now->copy()->startOfDay();
                $earliest = $project->start_date?->copy()->startOfDay();
                $latest = $project->end_date?->copy()->startOfDay();

                for ($index = 0; $index < $count; $index++) {
                    $member = $members[($project->id + $index) % $members->count()];
                    $task = self::TASKS[($project->id + $index) % count(self::TASKS)];

                    $status = match (true) {
                        $index === 0 => ProjectTaskStatus::Completed,
                        $index === 1 => ProjectTaskStatus::Pending,
                        $index % 3 === 2 => ProjectTaskStatus::Submitted,
                        default => ProjectTaskStatus::Returned,
                    };

                    // An open task's deadline leans a few days into the past
                    // (clamped to the project's own dates) so the Overdue
                    // state has something to show; the completed one sits a
                    // day behind it, still inside range.
                    $deadline = $status->isOpen()
                        ? $today->copy()->subDays(2 + $index)
                        : $today->copy()->subDay();

                    if ($earliest !== null && $deadline->lt($earliest)) {
                        $deadline = $earliest->copy();
                    }

                    if ($latest !== null && $deadline->gt($latest)) {
                        $deadline = $latest->copy();
                    }

                    $insert[] = [
                        'company_id' => $project->company_id,
                        'project_id' => $project->id,
                        'project_member_id' => $member->id,
                        'assignee_employee_id' => $member->employee_id,
                        'name' => $task['name'],
                        'description' => $task['description'],
                        'remarks' => null,
                        'deadline' => $deadline->toDateString(),
                        'stage' => $project->stage->value,
                        'status' => $status->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $projectsFilled++;
            });

        foreach (array_chunk($insert, 500) as $chunk) {
            ProjectTask::query()->insert($chunk);
        }

        $this->command?->info(sprintf('Project tasks added to %d project%s.', $projectsFilled, $projectsFilled === 1 ? '' : 's'));
    }
}
