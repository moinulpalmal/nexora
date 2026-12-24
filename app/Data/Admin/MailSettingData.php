<?php

namespace App\Data\Admin;

use App\Enums\Admin\MailEncryption;

/**
 * The validated mail server (ARCHITECTURE.md §9.4).
 *
 * A **blank password means "keep the stored one"**, which is why it is
 * nullable here and handled apart from the columns: the field is empty every
 * time the page loads, since the saved password is never sent to the browser.
 */
final readonly class MailSettingData
{
    public function __construct(
        public string $transport,
        public string $from_address,
        public string $from_name,
        public ?string $host = null,
        public ?int $port = null,
        public ?string $encryption = null,
        public ?string $username = null,
        public ?string $password = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'transport' => $this->transport,
            'host' => $this->host,
            'port' => $this->port,
            'encryption' => $this->encryption ?? MailEncryption::Starttls->value,
            'username' => $this->username,
            'from_address' => $this->from_address,
            'from_name' => $this->from_name,
        ];
    }
}
