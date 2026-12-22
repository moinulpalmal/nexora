<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * The tender types a combobox offers (ARCHITECTURE.md §8.5): the value, the
 * label, the code as a hint, and the status so an inactive row can be marked.
 * Group-wide, so every company is offered the same list (§9.10).
 */
class TenderTypeOptionsQuery
{
    public function __construct(private readonly TenderTypeRepository $tenderTypes) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->tenderTypes->allForOptions()
            ->map(fn (TenderType $tenderType): array => [
                'value' => $tenderType->id,
                'label' => $tenderType->name,
                'hint' => $tenderType->code,
                'status' => $tenderType->status->value,
            ])
            ->all());
    }
}
