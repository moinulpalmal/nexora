<?php

namespace App\Data\ProjectManagement;

use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\RecordStatus;

/**
 * The validated input of a project write (ARCHITECTURE.md §7).
 *
 * It carries no code and no stage: the code is generated when the project is
 * created and the stage starts at `ProjectStage::initial()` and moves only
 * through `ChangeProjectStageCommand`.
 */
final readonly class ProjectData
{
    public function __construct(
        public string $name,
        public int $client_id,
        public int $manager_employee_id,
        public ProjectBillingMethod $billing_method,
        public string $currency,
        public ?int $tender_type_id = null,
        public ?string $start_date = null,
        public ?string $end_date = null,
        public ?string $budget = null,
        public ?string $description = null,
        public RecordStatus $status = RecordStatus::Active,
        public ?string $tender_security_amount = null,
        public ?string $tender_submission_at = null,
        public ?string $tender_description = null,
    ) {}

    /**
     * The columns to write, with the enums back as their stored values.
     *
     * @return array{name: string, client_id: int, tender_type_id: int|null, tender_security_amount: string|null, tender_submission_at: string|null, tender_description: string|null, manager_employee_id: int, billing_method: string, currency: string, start_date: string|null, end_date: string|null, budget: string|null, description: string|null, status: string}
     */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'client_id' => $this->client_id,
            'tender_type_id' => $this->tender_type_id,
            'tender_security_amount' => $this->tender_security_amount,
            'tender_submission_at' => $this->tender_submission_at,
            'tender_description' => $this->tender_description,
            'manager_employee_id' => $this->manager_employee_id,
            'billing_method' => $this->billing_method->value,
            'currency' => $this->currency,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'budget' => $this->budget,
            'description' => $this->description,
            'status' => $this->status->value,
        ];
    }
}
