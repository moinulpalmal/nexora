<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use App\Commands\ProjectManagement\ProjectTaskGuard;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changing a task's name, description, remarks, assignee or deadline (owner,
 * 2026-12-26), under the rules of {@see ProjectTaskStoreRequest}.
 *
 * **Whether an `extension_reason` is required is the guard's to decide**
 * ({@see ProjectTaskGuard::extensionBlocker()}), by comparing the posted
 * deadline with the task's *current* one. The deadline rules are asked of the
 * guard too, so a refusal lands under its field.
 */
class ProjectTaskUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(ProjectTaskGuard $guard): array
    {
        $project = $this->route('project');
        $task = $this->route('task');

        $rules = [
            'project_member_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['bail', 'required', 'date_format:Y-m-d'],
            'extension_reason' => ['nullable', 'string', 'max:1000'],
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

        if ($task instanceof ProjectTask) {
            $rules['extension_reason'][] = Rule::requiredIf(fn (): bool => $guard->extensionBlocker(
                $task->deadline->toDateString(),
                (string) $this->input('deadline'),
                null,
            ) !== null);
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
            'extension_reason.required' => __('Moving the deadline later needs a reason.'),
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
