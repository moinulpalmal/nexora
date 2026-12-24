<?php

namespace App\Data\Hrm;

use App\Enums\RecordStatus;
use App\Services\Admin\SelectedCompany;

/**
 * The validated input of a department write (ARCHITECTURE.md §7).
 *
 * **There is no company**: the department belongs to the actor's selected
 * company, which the create command is told separately from
 * {@see SelectedCompany} — never a value a browser sent
 * (§9.10).
 *
 * `status` is nullable because the spreadsheet import may have no Status
 * column (§9.13): `null` means *leave it as it is* on an update, and the
 * column's own default on a create. The form always sends one.
 */
final readonly class DepartmentData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{code: string, name: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => $this->code,
            'name' => $this->name,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
