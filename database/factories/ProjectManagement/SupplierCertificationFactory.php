<?php

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A certification a supplier holds. The company follows the supplier, as
 * {@see ProjectMemberFactory} follows its project, so a default row is
 * consistent without a signed-in user.
 *
 * @extends Factory<SupplierCertification>
 */
class SupplierCertificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'company_id' => fn (array $attributes) => Supplier::withoutGlobalScopes()->whereKey($attributes['supplier_id'])->value('company_id'),
            'certification_id' => Certification::factory(),
            'certificate_no' => fake()->regexify('CERT-[0-9]{4}'),
            'issued_on' => fake()->dateTimeBetween('-2 years', '-1 year')->format('Y-m-d'),
            'expiry_date' => fake()->dateTimeBetween('+6 months', '+2 years')->format('Y-m-d'),
            'remarks' => null,
        ];
    }
}
