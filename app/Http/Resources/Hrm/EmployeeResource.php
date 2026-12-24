<?php

namespace App\Http\Resources\Hrm;

use App\Models\Hrm\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the employees table (ARCHITECTURE.md §7).
 *
 * **The salary is absent, not hidden**, unless the actor holds
 * `hrm.employees.view-compensation`: a column nobody may see is never sent to
 * the browser, where "hidden" is only a style.
 *
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'name' => $this->name,
            'email' => $this->email,
            'department_id' => $this->department_id,
            'department_name' => $this->department->name,
            'designation_id' => $this->designation_id,
            'designation_name' => $this->designation->name,
            'official_mobile_no' => $this->official_mobile_no,
            'personal_mobile_no' => $this->personal_mobile_no,
            'joining_date' => $this->joining_date?->toDateString(),
            ...($request->user()?->can('hrm.employees.view-compensation')
                ? ['monthly_salary' => $this->monthly_salary]
                : []),
            'status' => $this->status->value,
            'is_application_user' => $this->isApplicationUser(),
            'username' => $this->user?->username,
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
