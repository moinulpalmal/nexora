<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\TenderProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the goods a project's tender asks for (owner, 2026-12-23): a
 * {@see Product}, how many of it in a {@see Unit}, and optionally what one is
 * estimated to cost in the project's currency. Company-scoped (ARCHITECTURE.md
 * §9.10).
 *
 * **Deliberately not `Audited`**, like {@see TenderDocument}: the line is part of
 * its project, so its story is written on the *project's* history through
 * `AuditRecorder` (§9.3). `ActorObserver` still stamps who added and who last
 * changed the row.
 *
 * `company_id` and `project_id` are never fillable: the repository copies the
 * project's company onto the row, and the project is the route's. Decimals are
 * cast to strings so no precision is lost.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int $product_id
 * @property int $unit_id
 * @property numeric-string $quantity
 * @property numeric-string|null $unit_price
 * @property string|null $description
 * @property string|null $delivery_timeline
 * @property string|null $remarks
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 * @property-read Product $product
 * @property-read Unit $unit
 */
#[Fillable(['product_id', 'unit_id', 'quantity', 'unit_price', 'description', 'delivery_timeline', 'remarks'])]
#[ObservedBy(ActorObserver::class)]
class TenderProduct extends Model
{
    /** @use HasFactory<TenderProductFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * A deleted product still names the line until it is moved off.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class)->withTrashed();
    }

    /**
     * Quantity times the estimated unit price, to two decimals — `null` while no
     * price is set, so a line without a price adds nothing to the total.
     */
    public function lineTotal(): ?string
    {
        if ($this->unit_price === null) {
            return null;
        }

        return bcmul($this->quantity, $this->unit_price, 2);
    }

    /**
     * How the project's history names this line.
     */
    public function auditLabel(): string
    {
        return sprintf('%s × %s %s', $this->product->name, rtrim(rtrim($this->quantity, '0'), '.'), $this->unit->symbol ?? $this->unit->code);
    }
}
