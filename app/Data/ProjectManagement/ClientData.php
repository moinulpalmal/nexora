<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a client write (ARCHITECTURE.md §7).
 *
 * The ERP's one customer list (§5): Accounting's invoices will point at these same rows.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class ClientData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $address = null,
        public ?string $description = null,
        public ?string $contact_person = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{code: string, name: string, address?: string, description?: string, contact_person?: string, phone?: string, email?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => $this->code,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'contact_person' => $this->contact_person,
            'phone' => $this->phone,
            'email' => $this->email,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
