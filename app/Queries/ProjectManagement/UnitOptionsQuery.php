<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * The units of measure the tender product dialog's combobox offers (owner,
 * 2026-12-23): the value, the name, the printed symbol (or the code) as a hint,
 * the decimal places a quantity takes and the status. Every active unit, plus
 * any inactive unit a line of this project already names, so editing that line
 * still shows it (marked inactive).
 */
class UnitOptionsQuery
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly TenderProductRepository $lines,
    ) {}

    /**
     * @return list<array{value: int, label: string, hint: string, decimal_places: int, status: string}>
     */
    public function handle(Project $project): array
    {
        $named = $this->lines->forProject($project)->pluck('unit_id')->all();

        return array_values($this->units->allForOptions()
            ->filter(fn (Unit $unit): bool => $unit->isActive() || in_array($unit->id, $named, true))
            ->map(fn (Unit $unit): array => [
                'value' => $unit->id,
                'label' => $unit->name,
                'hint' => $unit->symbol ?? $unit->code,
                'decimal_places' => $unit->decimal_places,
                'status' => $unit->status->value,
            ])
            ->all());
    }
}
