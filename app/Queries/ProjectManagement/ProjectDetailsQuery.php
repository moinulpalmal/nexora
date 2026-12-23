<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\ProjectDetailsResource;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;
use Illuminate\Http\Request;

/**
 * Everything the Project Details page shows about one project
 * (ARCHITECTURE.md §7, §8.9). Later slices — milestones, tasks, members — get
 * queries of their own beside this one rather than widening it.
 */
class ProjectDetailsQuery
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly Request $request,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Project $project): array
    {
        return ProjectDetailsResource::make($this->projects->loadDetails($project))->toArray($this->request);
    }
}
