<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Editing another user's details. Roles and password have their own requests,
 * gated by their own permissions.
 */
class UserUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user') instanceof User ? $this->route('user')->id : null;

        return [
            'name' => $this->nameRules(),
            'username' => $this->usernameRules($userId),
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules(),
            'employee_code' => $this->employeeCodeRules($userId),
            'status' => ['required', Rule::enum(RecordStatus::class)],
            'avatar' => $this->avatarRules(),
            'remove_avatar' => ['boolean'],
        ];
    }

    /**
     * The validated input of the write (ARCHITECTURE.md §7).
     *
     * No password and no roles: each is its own form, command and permission.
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
            avatar: $this->file('avatar') instanceof UploadedFile ? $this->file('avatar') : null,
            removeAvatar: $this->boolean('remove_avatar'),
        );
    }
}
