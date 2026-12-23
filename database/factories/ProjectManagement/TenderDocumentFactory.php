<?php

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A tender document of a project. The company follows the project, as
 * {@see ProjectMemberFactory}.
 *
 * @extends Factory<TenderDocument>
 */
class TenderDocumentFactory extends Factory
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
            'name' => fake()->unique()->randomElement(['Trade licence', 'Bank solvency certificate', 'Tax return', 'Experience certificate', 'Company profile', 'Audit report']).' '.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->sentence(),
            'remarks' => null,
            'upload_deadline' => now()->addDays(10)->toDateString(),
            'project_member_id' => null,
        ];
    }
}
