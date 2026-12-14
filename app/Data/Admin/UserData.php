<?php

namespace App\Data\Admin;

use App\Enums\RecordStatus;
use App\Services\Admin\AvatarStorage;
use Illuminate\Http\UploadedFile;

/**
 * The validated input of a user write (ARCHITECTURE.md §7).
 *
 * The avatar is the uploaded file itself, because what the write needs is the
 * file: {@see AvatarStorage} turns it into a stored path.
 * `removeAvatar` is the edit form's tick-box, and is never both set with a file.
 */
final readonly class UserData
{
    /**
     * @param  list<string>  $roles  only honoured on create; afterwards roles are their own command
     */
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public RecordStatus $status,
        public ?string $phone = null,
        public ?string $employee_code = null,
        public ?string $password = null,
        public array $roles = [],
        public ?UploadedFile $avatar = null,
        public bool $removeAvatar = false,
        public bool $notify = false,
    ) {}

    /**
     * The columns to write. The password is not here: it is hashed by the
     * model's cast and set apart from the rest.
     *
     * @return array{name: string, username: string, email: string, phone: string|null, employee_code: string|null, status: string}
     */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'employee_code' => $this->employee_code,
            'status' => $this->status->value,
        ];
    }
}
