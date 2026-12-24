<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a certification write (ARCHITECTURE.md §7).
 *
 * A catalogue of standards, not certificates anyone holds — group-wide (§9.10) and seeded (§9.14). Nothing references a certification yet, so there is no deletion guard.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class CertificationData
{
    public function __construct(
        public int $certification_category_id,
        public string $code,
        public string $name,
        public ?string $issuing_body = null,
        public ?string $version = null,
        public ?string $description = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{certification_category_id: int, code: string, name: string, issuing_body?: string, version?: string, description?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'certification_category_id' => $this->certification_category_id,
            'code' => $this->code,
            'name' => $this->name,
            'issuing_body' => $this->issuing_body,
            'version' => $this->version,
            'description' => $this->description,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
