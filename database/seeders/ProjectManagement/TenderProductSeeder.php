<?php

namespace Database\Seeders\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use Illuminate\Database\Seeder;

/**
 * Gives every Upcoming project its tender products (owner, 2026-12-23) — two to
 * four invented, organization-neutral lines taken from the project's own
 * company's active products. Run it alone with
 * `php artisan db:seed --class="Database\Seeders\ProjectManagement\TenderProductSeeder"`;
 * `DatabaseSeeder` also calls it outside production, after the demo projects.
 *
 * - **Development data, not a seeded master** (ARCHITECTURE.md §9.14): it is
 *   skipped in production by `DatabaseSeeder`, and refuses to run there when
 *   called directly.
 * - **Idempotent and additive:** only an **Upcoming, undeleted project that has no
 *   tender product yet** is given lines, so a re-run adds nothing and never
 *   touches a list someone has already started. A project a person has since
 *   moved on, or deleted, gets none, and neither does one whose company has no
 *   active product (or when there is no active unit of measure).
 * - **Lines are picked by the project's id**, so the same data gives the same
 *   lines: the product and the unit rotate through the company's active ones, the
 *   quantity keeps to the unit's decimal places, every line but the last carries
 *   an estimated price and the last has none, so the unpriced state has
 *   something to show.
 * - **A console write:** rows are inserted with an explicit company and project
 *   id, unaudited and without actor stamps (§9.3).
 */
class TenderProductSeeder extends Seeder
{
    /**
     * What each line says besides its product: the spec, the delivery timeline,
     * the quantity in whole units and the unit price.
     *
     * @var list<array{description: string, timeline: string, quantity: int, price: string}>
     */
    public const array LINES = [
        ['description' => 'Standard grade, to the specification in the tender notice.', 'timeline' => 'Within 30 days of order', 'quantity' => 40, 'price' => '1250.00'],
        ['description' => 'Delivered in sealed original packaging, with a test certificate.', 'timeline' => 'Within 45 days of order', 'quantity' => 12, 'price' => '8400.50'],
        ['description' => 'Supplied with a one-year warranty.', 'timeline' => 'In two equal batches, 30 and 60 days from order', 'quantity' => 150, 'price' => '315.75'],
        ['description' => 'Sample to be approved before bulk delivery.', 'timeline' => 'Within 60 days of sample approval', 'quantity' => 25, 'price' => '2200.00'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Tender products are sample data and are not seeded in production.');

            return;
        }

        $units = Unit::query()
            ->where('status', RecordStatus::Active->value)
            ->orderBy('id')
            ->get(['id', 'decimal_places']);

        if ($units->isEmpty()) {
            $this->command?->warn('There is no active unit of measure; tender products were not seeded.');

            return;
        }

        $now = now();
        $insert = [];
        $projectsFilled = 0;
        $productIdsByCompany = [];

        Project::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('stage', ProjectStage::Upcoming->value)
            ->whereNotIn('id', TenderProduct::query()->withoutGlobalScopes()->select('project_id'))
            ->orderBy('id')
            ->each(function (Project $project) use ($units, $now, &$insert, &$projectsFilled, &$productIdsByCompany): void {
                $productIdsByCompany[$project->company_id] ??= Product::query()
                    ->withoutGlobalScopes()
                    ->where('company_id', $project->company_id)
                    ->where('status', RecordStatus::Active->value)
                    ->whereNull('deleted_at')
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();

                $productIds = $productIdsByCompany[$project->company_id];

                if ($productIds === []) {
                    return;
                }

                $count = 2 + $project->id % 3;

                for ($index = 0; $index < $count; $index++) {
                    $line = self::LINES[($project->id + $index) % count(self::LINES)];
                    $unit = $units[($project->id + $index) % $units->count()];

                    $insert[] = [
                        'company_id' => $project->company_id,
                        'project_id' => $project->id,
                        'product_id' => $productIds[($project->id + $index) % count($productIds)],
                        'unit_id' => $unit->id,
                        'quantity' => $this->quantityIn($unit, $line['quantity'], $index),
                        'unit_price' => $index === $count - 1 ? null : $line['price'],
                        'description' => $line['description'],
                        'delivery_timeline' => $line['timeline'],
                        'remarks' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $projectsFilled++;
            });

        foreach (array_chunk($insert, 500) as $chunk) {
            TenderProduct::query()->insert($chunk);
        }

        $this->command?->info(sprintf('Tender products added to %d project%s.', $projectsFilled, $projectsFilled === 1 ? '' : 's'));
    }

    /**
     * The quantity as a decimal string with exactly the unit's decimal places — a
     * half is added to every other line where the unit takes decimals.
     */
    private function quantityIn(Unit $unit, int $whole, int $index): string
    {
        $places = max(0, $unit->decimal_places);
        $quantity = $whole + ($places > 0 && $index % 2 === 1 ? 0.5 : 0);

        return number_format($quantity, $places, '.', '');
    }
}
