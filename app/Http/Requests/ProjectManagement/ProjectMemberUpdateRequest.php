<?php

namespace App\Http\Requests\ProjectManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Changing a team member's role on the project (owner, 2026-12-23). The
 * employee is not editable: the route names the member, and the command holds
 * the rules (a closed project's team is read-only).
 */
class ProjectMemberUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'role' => is_string($role = $this->input('role')) ? trim((string) preg_replace('/\s+/', ' ', $role)) : $role,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => __('Enter the role this person has on the project.'),
        ];
    }

    public function role(): string
    {
        return $this->string('role')->value();
    }
}
