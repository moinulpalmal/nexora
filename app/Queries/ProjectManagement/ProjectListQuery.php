<?php

namespace App\Queries\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use App\Http\Resources\ProjectManagement\ProjectResource;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One stage's projects list: one page of rows for the open tab
 * (ARCHITECTURE.md §7, §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class ProjectListQuery
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(ProjectStage $stage, array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->projects
            ->paginateForList($stage, $filters, $trashed)
            ->through(fn (Project $project): array => ProjectResource::make($project)->toArray($this->request));
    }
}
