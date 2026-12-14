<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Concerns\RoleAssignmentRules;
use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules, RoleAssignmentRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(),
            'username' => $this->usernameRules(),
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
            'phone' => $this->phoneRules(),
            'employee_code' => $this->employeeCodeRules(),
            'status' => ['required', Rule::enum(RecordStatus::class)],
            'avatar' => $this->avatarRules(),
            // Email the new user their sign-in details.
            'notify' => ['boolean'],
            ...$this->roleListRules(),
        ];
    }

    /**
     * The validated input of the write (ARCHITECTURE.md §7).
     */
    public function toData(): UserData
    {
        return new UserData(
            name: $this->string('name')->value(),
            username: $this->string('username')->value(),
            email: $this->string('email')->value(),
            status: RecordStatus::from($this->string('status')->value()),
            phone: $this->filled('phone') ? $this->string('phone')->value() : null,
            employee_code: $this->filled('employee_code') ? $this->string('employee_code')->value() : null,
            password: $this->string('password')->value(),
            roles: $this->submittedRoles(),
            avatar: $this->file('avatar') instanceof UploadedFile ? $this->file('avatar') : null,
            notify: $this->boolean('notify'),
        );
    }
}
