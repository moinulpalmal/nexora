<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use App\Commands\ProjectManagement\ProjectTaskGuard;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Assigning a task: a name, what it is, remarks, the assignee and the
 * deadline (owner, 2026-12-26).
 *
 * **The project comes from the route, never the body.** The assignee must be
 * an *active* member of *this* project's team — {@see ProjectTaskGuard}
 * holds the same rule because a task may be written without a form.
 */
class ProjectTaskStoreRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(ProjectTaskGuard $guard): array
    {
        $project = $this->route('project');

        $rules = [
            'project_member_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['bail', 'required', 'date_format:Y-m-d'],
        ];

        if ($project instanceof Project) {
            $rules['project_member_id'][] = Rule::exists('project_members', 'id')
                ->where('project_id', $project->id)
                ->where('status', RecordStatus::Active->value);

            $rules['deadline'][] = function (string $attribute, mixed $value, Closure $fail) use ($guard, $project): void {
                $blocker = $guard->deadlineBlocker($project, (string) $value);

                if ($blocker !== null) {
                    $fail($blocker);
                }
            };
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
