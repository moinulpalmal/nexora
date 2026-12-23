<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderProductData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use Illuminate\Support\Collection;

/**
 * The tender_products table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3). The rows are not audited themselves —
 * the command records the change on the project.
 */
class EloquentTenderProductRepository implements TenderProductRepository
{
    public function forProject(Project $project): Collection
    {
        return TenderProduct::query()
            ->where('project_id', $project->id)
            ->with(['product.category', 'unit'])
            ->orderBy('id')
            ->get();
    }

    public function create(Project $project, TenderProductData $data): TenderProduct
    {
        $line = new TenderProduct($this->attributes($data));
        $line->project_id = $project->id;
        $line->company_id = $project->company_id;
        $line->save();

        return $line;
    }

    public function update(TenderProduct $line, TenderProductData $data): void
    {
        $line->update($this->attributes($data));
    }

    public function delete(TenderProduct $line): void
    {
        $line->delete();
    }

    public function countUsingProduct(int $productId): int
    {
        return TenderProduct::withoutGlobalScopes()->where('product_id', $productId)->count();
    }

    public function countUsingUnit(int $unitId): int
    {
        return TenderProduct::withoutGlobalScopes()->where('unit_id', $unitId)->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TenderProductData $data): array
    {
        return [
            'product_id' => $data->product_id,
            'unit_id' => $data->unit_id,
            'quantity' => $data->quantity,
            'unit_price' => $data->unit_price,
            'description' => $data->description,
            'delivery_timeline' => $data->delivery_timeline,
            'remarks' => $data->remarks,
        ];
    }
}
