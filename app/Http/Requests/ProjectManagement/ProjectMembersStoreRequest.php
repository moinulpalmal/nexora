<?php

namespace App\Http\Requests\ProjectManagement;

use App\Data\ProjectManagement\ProjectMemberData;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding employees to a project's team: one or several rows, each an employee
 * and the role they hold on the project (owner, 2026-12-23).
 *
 * **The project comes from the route, never the body.** Each employee must be
 * an active one of the selected company — `Rule::exists` builds a raw query
 * that ignores the model's scope, so the company is named here — and neither
 * the project's own manager nor someone already on the team. An employee named
 * twice is refused by `distinct`. The command holds the same rules about the
 * manager and the team, because it may be reached without a form.
 */
class ProjectMembersStoreRequest extends FormRequest
{
    /** Rows one save may carry. */
    public const int MAX_ROWS = 50;

    protected function prepareForValidation(): void
    {
        $members = $this->input('members');

        if (! is_array($members)) {
            return;
        }

        $this->merge(['members' => array_map(
            fn (mixed $row): mixed => is_array($row) && is_string($row['role'] ?? null)
                ? [...$row, 'role' => trim((string) preg_replace('/\s+/', ' ', $row['role']))]
                : $row,
            $members,
        )]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $companyId = app(SelectedCompany::class)->id() ?? 0;

        $managerId = $project instanceof Project ? $project->manager_employee_id : 0;
        $onTeam = $project instanceof Project ? app(ProjectMemberRepository::class)->employeeIdsIn($project) : [];

        return [
            'members' => ['required', 'array', 'min:1', 'max:'.self::MAX_ROWS],
            'members.*' => ['array'],
            'members.*.employee_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('employees', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at')
                    ->where('status', RecordStatus::Active->value),
                Rule::notIn([$managerId]),
                Rule::notIn($onTeam),
            ],
            'members.*.role' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'members.required' => __('Choose at least one employee to add.'),
            'members.min' => __('Choose at least one employee to add.'),
            'members.max' => __('At most :max employees can be added at once.', ['max' => self::MAX_ROWS]),
            'members.*.employee_id.exists' => __('Choose an active employee of this company.'),
            'members.*.employee_id.distinct' => __('Each employee can be added once.'),
            'members.*.employee_id.not_in' => __('The project manager leads the team, and anyone already on the team — active or inactive — cannot be added again. Activate an inactive member from the Team tab instead.'),
            'members.*.role.required' => __('Enter the role this person has on the project.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'members.*.employee_id' => __('employee'),
            'members.*.role' => __('role'),
        ];
    }

    /**
     * @return list<ProjectMemberData>
     */
    public function toData(): array
    {
        return array_map(
            fn (array $row): ProjectMemberData => new ProjectMemberData(
                employee_id: (int) $row['employee_id'],
                role: (string) $row['role'],
            ),
            array_values($this->array('members')),
        );
    }
}
