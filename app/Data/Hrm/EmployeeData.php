<?php

namespace App\Data\Hrm;

use App\Enums\RecordStatus;

/**
 * The validated input of an employee write from the form (ARCHITECTURE.md §7).
 *
 * `includesSalary` is why the salary is not simply nullable: an actor without
 * `hrm.employees.view-compensation` sends no salary field at all, and their
 * save must **leave the stored one alone** rather than clear it. The sheet
 * importer does not build this DTO — it writes partial rows, a column the file
 * does not have staying as it is — and goes through the commands' row path
 * instead (§9.13).
 *
 * There is no `company_id`: the employee belongs to the selected company,
 * which the command stamps (§9.10).
 */
final readonly class EmployeeData
{
    public function __construct(
        public string $employee_code,
        public string $name,
        public string $email,
        public int $department_id,
        public int $designation_id,
        public RecordStatus $status,
        public ?string $official_mobile_no = null,
        public ?string $personal_mobile_no = null,
        public ?string $joining_date = null,
        public ?string $monthly_salary = null,
        public bool $includesSalary = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        $attributes = [
            'employee_code' => $this->employee_code,
            'name' => $this->name,
            'email' => $this->email,
            'department_id' => $this->department_id,
            'designation_id' => $this->designation_id,
            'official_mobile_no' => $this->official_mobile_no,
            'personal_mobile_no' => $this->personal_mobile_no,
            'joining_date' => $this->joining_date,
            'status' => $this->status->value,
        ];

        if ($this->includesSalary) {
            $attributes['monthly_salary'] = $this->monthly_salary;
        }

        return $attributes;
    }
}
