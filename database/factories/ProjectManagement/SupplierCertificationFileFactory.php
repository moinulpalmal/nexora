<?php

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A stored file of a supplier certification. Only the row: tests that read
 * the bytes put them on a fake disk themselves.
 *
 * @extends Factory<SupplierCertificationFile>
 */
class SupplierCertificationFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_certification_id' => SupplierCertification::factory(),
            'company_id' => fn (array $attributes) => SupplierCertification::withoutGlobalScopes()->whereKey($attributes['supplier_certification_id'])->value('company_id'),
            'original_name' => fake()->word().'.pdf',
            'path' => 'supplier-certifications/'.Str::uuid().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 900_000),
        ];
    }
}
