<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\ProjectMemberResource;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use Illuminate\Http\Request;

/**
 * A project's team as its details page shows it — the members in the order they
 * joined (owner, 2026-12-23). The manager is the project's own field and is not
 * in this list.
 */
class ProjectTeamQuery
{
    public function __construct(
        private readonly ProjectMemberRepository $members,
        private readonly Request $request,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(Project $project): array
    {
        return array_values($this->members->forProject($project)
            ->map(fn (ProjectMember $member): array => ProjectMemberResource::make($member)->toArray($this->request))
            ->all());
    }
}
