<?php

namespace App\Data\Admin;

use App\Enums\RecordStatus;

/**
 * The validated input of a company write (ARCHITECTURE.md §7).
 */
final readonly class CompanyData
{
    public function __construct(
        public string $name,
        public string $short_code,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * @return array{name: string, short_code: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'name' => $this->name,
            'short_code' => $this->short_code,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
