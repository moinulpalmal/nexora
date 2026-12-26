<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Accepting or returning a task's report (owner, 2026-12-26). Whether a
 * reason is required for a return is the command's guard to decide.
 */
class ProjectTaskReviewRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:accept,return'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => __('Choose whether to accept or return this report.'),
        ];
    }

    public function accepted(): bool
    {
        return $this->validated('decision') === 'accept';
    }

    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }
}
