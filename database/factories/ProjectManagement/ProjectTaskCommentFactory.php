<?php

declare(strict_types=1);

namespace Database\Factories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * One entry of a task's thread. The company follows the task, as
 * {@see ProjectTaskFactory}.
 *
 * @extends Factory<ProjectTaskComment>
 */
class ProjectTaskCommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_task_id' => ProjectTask::factory(),
            'company_id' => fn (array $attributes) => ProjectTask::withoutGlobalScopes()->whereKey($attributes['project_task_id'])->value('company_id'),
            'kind' => ProjectTaskCommentKind::Comment,
            'body' => fake()->sentence(),
        ];
    }
}
