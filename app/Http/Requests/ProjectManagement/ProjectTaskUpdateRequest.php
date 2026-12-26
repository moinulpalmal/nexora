<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changing a task's name, description, remarks, assignee or deadline (owner,
 * 2026-12-26), under the rules of {@see ProjectTaskStoreRequest}.
 *
 * **Whether an `extension_reason` is required is the guard's to decide**
 * ({@see ProjectTaskGuard::dataBlocker()}), because it depends on comparing
 * the posted deadline against the task's *current* one — this form only
 * carries the value along.
 */
class ProjectTaskUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        $rules = [
            'project_member_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'extension_reason' => ['nullable', 'string', 'max:1000'],
        ];

        if ($project instanceof Project) {
            $rules['project_member_id'][] = Rule::exists('project_members', 'id')
                ->where('project_id', $project->id)
                ->where('status', RecordStatus::Active->value);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'project_member_id.required' => __('Choose who this task is assigned to.'),
            'project_member_id.exists' => __('Choose an active member of this project\'s team.'),
            'name.required' => __('Enter the name of the task.'),
            'deadline.required' => __('Choose the deadline.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'project_member_id' => __('assignee'),
        ];
    }

    /**
     * The member resolved from the validated `project_member_id`.
     */
    public function member(): ProjectMember
    {
        return ProjectMember::query()->with('employee')->findOrFail((int) $this->validated('project_member_id'));
    }

    public function extensionReason(): ?string
    {
        $reason = $this->validated('extension_reason');

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }

    public function toData(): ProjectTaskData
    {
        $validated = $this->validated();

        return new ProjectTaskData(
            name: (string) $validated['name'],
            description: $this->blankToNull($validated['description'] ?? null),
            remarks: $this->blankToNull($validated['remarks'] ?? null),
            deadline: (string) $validated['deadline'],
        );
    }

    private function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
