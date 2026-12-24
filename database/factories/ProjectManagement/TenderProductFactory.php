<?php

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A tender product line of a project. The company follows the project and the
 * product is made in that company, as {@see TenderDocumentFactory}.
 *
 * @extends Factory<TenderProduct>
 */
class TenderProductFactory extends Factory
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
            'product_id' => fn (array $attributes) => Product::factory()->create(['company_id' => $attributes['company_id']])->id,
            'unit_id' => fn () => Unit::factory()->create(['decimal_places' => 2])->id,
            'quantity' => fake()->numberBetween(1, 500),
            'unit_price' => fake()->randomFloat(2, 1, 5000),
            'description' => fake()->sentence(),
            'delivery_timeline' => null,
            'remarks' => null,
        ];
    }

    public function unpriced(): static
    {
        return $this->state(fn (array $attributes) => ['unit_price' => null]);
    }
}
