<?php

namespace App\Http\Requests\ProjectManagement;

use App\Commands\ProjectManagement\TenderDocumentGuard;
use App\Data\ProjectManagement\TenderDocumentData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating or changing a tender document: a name, what it is, remarks, the
 * upload deadline and — optionally — the team member responsible (owner,
 * 2026-12-23).
 *
 * **The project comes from the route, never the body.** The name is unique on
 * the project ignoring case, the responsible member must be on *this* project's
 * team, and the deadline may not fall after the tender's submission date when
 * one is set. {@see TenderDocumentGuard} holds the
 * same rules because a document may be written without a form.
 */
class TenderDocumentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? trim((string) preg_replace('/\s+/', ' ', $name)) : $name,
            'project_member_id' => $this->input('project_member_id') === '' ? null : $this->input('project_member_id'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $document = $this->route('tenderDocument');

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'upload_deadline' => ['required', 'date_format:Y-m-d'],
            'project_member_id' => ['nullable', 'integer'],
        ];

        if (! $project instanceof Project) {
            return $rules;
        }

        $exceptId = $document instanceof TenderDocument ? $document->id : null;

        $rules['name'][] = function (string $attribute, mixed $value, Closure $fail) use ($project, $exceptId): void {
            if (is_string($value) && app(TenderDocumentRepository::class)->nameTaken($project, $value, $exceptId)) {
                $fail(__('This project already has a tender document with that name.'));
            }
        };

        $rules['project_member_id'][] = Rule::exists('project_members', 'id')->where('project_id', $project->id);

        if ($project->tender_submission_at !== null) {
            $rules['upload_deadline'][] = 'before_or_equal:'.$project->tender_submission_at->format('Y-m-d');
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Enter the name of the document.'),
            'upload_deadline.required' => __('Choose the upload deadline.'),
            'upload_deadline.before_or_equal' => __('The upload deadline cannot be after the tender submission date.'),
            'project_member_id.exists' => __('Choose a member of this project\'s team.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'upload_deadline' => __('upload deadline'),
            'project_member_id' => __('responsible member'),
        ];
    }

    public function toData(): TenderDocumentData
    {
        $validated = $this->validated();

        return new TenderDocumentData(
            name: (string) $validated['name'],
            description: $this->blankToNull($validated['description'] ?? null),
            remarks: $this->blankToNull($validated['remarks'] ?? null),
            upload_deadline: (string) $validated['upload_deadline'],
            project_member_id: isset($validated['project_member_id']) ? (int) $validated['project_member_id'] : null,
        );
    }

    private function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
