<?php

declare(strict_types=1);

namespace Database\Factories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A task of a project. The company and the stage follow the project, and the
 * assignee follows a member made on it, as {@see ProjectMemberFactory}.
 *
 * @extends Factory<ProjectTask>
 */
class ProjectTaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'company_id' => fn (array $attributes) => Project::withoutGlobalScopes()->whereKey($attributes['project_id'])->value('company_id'),
            'project_member_id' => fn (array $attributes) => ProjectMember::factory()->create([
                'project_id' => $attributes['project_id'],
                'company_id' => $attributes['company_id'],
            ])->id,
            'assignee_employee_id' => fn (array $attributes) => ProjectMember::withoutGlobalScopes()->whereKey($attributes['project_member_id'])->value('employee_id'),
            'name' => fake()->unique()->sentence(3),
            'description' => fake()->sentence(),
            'remarks' => null,
            'deadline' => now()->addDays(10)->toDateString(),
            'stage' => fn (array $attributes) => Project::withoutGlobalScopes()->whereKey($attributes['project_id'])->value('stage'),
            'status' => ProjectTaskStatus::Pending,
        ];
    }
}
