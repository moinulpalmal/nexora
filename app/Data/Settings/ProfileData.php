<?php

namespace App\Data\Settings;

use App\Data\Admin\UserData;
use Illuminate\Http\UploadedFile;

/**
 * What the signed-in user may change about their own account
 * (ARCHITECTURE.md §5, Settings).
 *
 * Not status, employee code or roles: those are administrators' business and
 * the request does not accept them, which is why this is its own DTO and not
 * {@see UserData}.
 */
final readonly class ProfileData
{
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public ?string $phone = null,
        public ?UploadedFile $avatar = null,
        public bool $removeAvatar = false,
    ) {}

    /**
     * @return array{name: string, username: string, email: string, phone: string|null}
     */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
