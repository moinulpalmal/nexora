<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One member of a project's team, as the Project Details page reads it.
 *
 * The employee is named field by field on purpose. Anyone who may view projects
 * reads the team, so an employee's salary and personal number never travel with
 * their name (owner, 2026-12-23; as {@see ProjectDetailsResource}).
 *
 * `status` is the **employee's** own active/inactive flag; `member_status`
 * (owner, 2026-12-26) is the **membership's** — whether this person is
 * currently an active member of *this* project's team, independent of
 * whether their employee record is active.
 *
 * @mixin ProjectMember
 */
class ProjectMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'name' => $this->employee->name,
            'employee_code' => $this->employee->employee_code,
            'designation' => $this->employee->designation->name,
            'role' => $this->role,
            'phone' => $this->employee->official_mobile_no,
            'email' => $this->employee->email,
            'status' => $this->employee->status->value,
            'member_status' => $this->status->value,
            'deleted' => $this->employee->trashed(),
        ];
    }
}
