<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\TenderProductResource;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Repositories\ProjectManagement\TenderProductRepository;
use Illuminate\Http\Request;

/**
 * A project's tender products as its details page shows them (owner,
 * 2026-12-23): the lines in the order they were added, and the grand total — the
 * sum of the priced lines' totals in the project's currency, two decimals, or
 * `null` while no line has a price. Anyone who can see the project reads both.
 */
class TenderProductsQuery
{
    public function __construct(
        private readonly TenderProductRepository $lines,
        private readonly Request $request,
    ) {}

    /**
     * @return array{lines: list<array<string, mixed>>, total: string|null}
     */
    public function handle(Project $project): array
    {
        $lines = $this->lines->forProject($project);

        $total = null;

        foreach ($lines as $line) {
            /** @var TenderProduct $line */
            $lineTotal = $line->lineTotal();

            if (is_numeric($lineTotal)) {
                $total = bcadd($total ?? '0', $lineTotal, 2);
            }
        }

        return [
            'lines' => array_values($lines
                ->map(fn (TenderProduct $line): array => TenderProductResource::make($line)->toArray($this->request))
                ->all()),
            'total' => $total,
        ];
    }
}
