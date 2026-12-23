<?php

namespace Database\Factories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Projects always name their company (as `ClientFactory`): the client and the
 * manager are built for that same company, so a default project is consistent
 * without a signed-in user.
 *

 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'code' => fake()->unique()->regexify('[A-Z]{4}-PRJ-2026-[0-9]{4}'),
            'name' => rtrim(fake()->unique()->sentence(3), '.'),
            'client_id' => fn (array $attributes) => Client::factory()->create(['company_id' => $attributes['company_id']])->id,
            'tender_type_id' => null,
            'tender_security_amount' => null,
            'tender_submission_at' => null,
            'tender_description' => null,
            'manager_employee_id' => fn (array $attributes) => Employee::factory()->create(['company_id' => $attributes['company_id']])->id,
            'billing_method' => ProjectBillingMethod::Milestone,
            'currency' => 'BDT',
            'start_date' => null,
            'end_date' => null,
            'budget' => null,
            'description' => null,
            'stage' => ProjectStage::Upcoming,
            'status' => RecordStatus::Active,
        ];
    }

    public function inStage(ProjectStage $stage): static
    {
        return $this->state(fn (array $attributes) => ['stage' => $stage]);
    }

    /**
     * A project procured through a tender, with the three fields that a tender
     * type makes required.
     */
    public function tendered(): static
    {
        return $this->state(fn (array $attributes) => [
            'tender_type_id' => TenderType::factory(),
            'tender_security_amount' => '50000.00',
            'tender_submission_at' => '2027-01-05 14:00:00',
            'tender_description' => 'Open tender for the full scope of work.',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => RecordStatus::Inactive]);
    }
}
