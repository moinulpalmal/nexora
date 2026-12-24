<?php

namespace Database\Factories\ProjectManagement;

use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A member of a project's team. The company follows the project and the
 * employee is made in it, so a default member is consistent without a signed-in
 * user (as {@see ProjectFactory}).
 *
 * @extends Factory<ProjectMember>
 */
class ProjectMemberFactory extends Factory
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
            'employee_id' => fn (array $attributes) => Employee::factory()->create(['company_id' => $attributes['company_id']])->id,
            'role' => fake()->randomElement(['Developer', 'Site Engineer', 'QA Lead', 'Designer']),
        ];
    }
}
