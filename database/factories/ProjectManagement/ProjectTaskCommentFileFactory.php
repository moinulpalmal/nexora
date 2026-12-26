<?php

declare(strict_types=1);

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * One file attached to a task thread entry. The company follows the comment,
 * as {@see ProjectTaskCommentFactory}.
 *
 * @extends Factory<ProjectTaskCommentFile>
 */
class ProjectTaskCommentFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_task_comment_id' => ProjectTaskComment::factory(),
            'company_id' => fn (array $attributes) => ProjectTaskComment::withoutGlobalScopes()->whereKey($attributes['project_task_comment_id'])->value('company_id'),
            'original_name' => fake()->word().'.pdf',
            'path' => 'project-tasks/'.fake()->uuid().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
        ];
    }
}
