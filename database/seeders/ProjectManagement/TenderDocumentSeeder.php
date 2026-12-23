<?php

namespace Database\Seeders\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use Illuminate\Database\Seeder;

/**
 * Gives every Upcoming project its tender checklist (owner, 2026-12-23) — three
 * invented, organization-neutral papers, **without files** (a seeder cannot
 * upload). Run it alone with
 * `php artisan db:seed --class="Database\Seeders\ProjectManagement\TenderDocumentSeeder"`;
 * `DatabaseSeeder` also calls it outside production, after the demo projects.
 *
 * - **Development data, not a seeded master** (ARCHITECTURE.md §9.14): it is
 *   skipped in production by `DatabaseSeeder`, and refuses to run there when
 *   called directly.
 * - **Idempotent and additive:** only an **Upcoming, undeleted project that has no
 *   tender document yet** is given the set, so a re-run adds nothing and never
 *   touches a checklist someone has already started. A project a person has
 *   since moved on, or deleted, gets none.
 * - **The first paper is assigned** to the project's first team member (when it
 *   has one); the others are unassigned. Deadlines are counted from the day it
 *   runs — one already past, so the Overdue state has something to show — and
 *   never fall after the project's tender submission date.
 * - **A console write:** rows are inserted with an explicit company and project
 *   id, unaudited and without actor stamps (§9.3).
 */
class TenderDocumentSeeder extends Seeder
{
    /**
     * The papers each tender needs: a name, what it is, and the deadline in days
     * from today.
     *
     * @var list<array{name: string, description: string, days: int}>
     */
    public const array DOCUMENTS = [
        ['name' => 'Trade licence copy', 'description' => 'A current copy of the company trade licence.', 'days' => -2],
        ['name' => 'Bank solvency certificate', 'description' => 'Issued by the company bank within the last 30 days.', 'days' => 5],
        ['name' => 'Experience certificates', 'description' => 'Completion certificates of similar past work.', 'days' => 12],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Tender documents are sample data and are not seeded in production.');

            return;
        }

        $now = now();
        $insert = [];

        Project::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('stage', ProjectStage::Upcoming->value)
            ->whereNotIn('id', TenderDocument::query()->withoutGlobalScopes()->select('project_id'))
            ->orderBy('id')
            ->each(function (Project $project) use ($now, &$insert): void {
                $memberId = ProjectMember::query()->withoutGlobalScopes()->where('project_id', $project->id)->orderBy('id')->value('id');
                $latest = $project->tender_submission_at?->copy()->startOfDay();

                foreach (self::DOCUMENTS as $index => $document) {
                    $deadline = now()->startOfDay()->addDays($document['days']);

                    if ($latest !== null && $deadline->gt($latest)) {
                        $deadline = $latest->copy();
                    }

                    $insert[] = [
                        'company_id' => $project->company_id,
                        'project_id' => $project->id,
                        'name' => $document['name'],
                        'description' => $document['description'],
                        'remarks' => null,
                        'upload_deadline' => $deadline->toDateString(),
                        'project_member_id' => $index === 0 ? $memberId : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            });

        foreach (array_chunk($insert, 500) as $chunk) {
            TenderDocument::query()->insert($chunk);
        }

        $this->command?->info(sprintf('Tender documents added to %d project%s.', intdiv(count($insert), count(self::DOCUMENTS)), intdiv(count($insert), count(self::DOCUMENTS)) === 1 ? '' : 's'));
    }
}
