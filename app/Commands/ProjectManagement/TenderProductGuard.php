<?php

namespace App\Commands\ProjectManagement;

use App\Data\ProjectManagement\TenderProductData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Role;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\User;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * The rules a project's tender products are held to (owner, 2026-12-23),
 * written once so the three commands and the form request cannot word them
 * differently. Each is a guard and not a gate, so it binds a super admin too
 * (ARCHITECTURE.md §9.1) — **except the team lock**, which a super admin passes,
 * as with {@see TenderDocumentUploadGuard}. Each answers with the sentence that
 * names what blocks the write, or `null` when it may go ahead. The commands ask
 * in this order: stage, team, data.
 */
class TenderProductGuard
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly UnitRepository $units,
        private readonly ProjectMemberRepository $members,
    ) {}

    /**
     * Tender products are written only while the project is Upcoming; on every
     * other stage they are read-only.
     */
    public function stageBlocker(Project $project): ?string
    {
        if ($project->stage !== ProjectStage::Upcoming) {
            return __('Tender products can be changed only while the project is Upcoming.');
        }

        return null;
    }

    /**
     * Only the project's manager or a member of its team may write the list; any
     * member may change any line. An actor is matched to the team through the
     * employee their account is linked to (`employees.user_id`); an account with
     * no employee is refused. A super admin passes.
     */
    public function teamBlocker(Project $project, ?User $actor): ?string
    {
        if ($actor?->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        $employeeId = $actor?->employee?->id;

        if ($employeeId !== null
            && ($project->manager_employee_id === $employeeId
                || in_array($employeeId, $this->members->activeEmployeeIdsIn($project), true))) {
            return null;
        }

        return __('Only the project manager or a member of the team can change the tender products.');
    }

    /**
     * What a form request also checks, held here because a line may be written
     * without a form: the product is one of the project's company and the unit
     * a live one (each active, unless it is what the line being edited already
     * has), the quantity is above zero with no more decimals than the unit
     * takes, and the estimated price is not negative, to two decimals.
     */
    public function dataBlocker(Project $project, TenderProductData $data, ?TenderProduct $existing = null): ?string
    {
        $product = $this->products->activeByIds([$data->product_id])->first();

        if ($product === null || (int) $product->company_id !== (int) $project->company_id) {
            return __('Choose a product of this project\'s company.');
        }

        if (! $product->isActive() && $existing?->product_id !== $data->product_id) {
            return __('Choose an active product.');
        }

        $unit = $this->units->activeByIds([$data->unit_id])->first();

        if ($unit === null) {
            return __('Choose a unit of measure.');
        }

        if (! $unit->isActive() && $existing?->unit_id !== $data->unit_id) {
            return __('Choose an active unit of measure.');
        }

        if (! is_numeric($data->quantity) || preg_match('/^\d+(\.\d+)?$/', $data->quantity) !== 1 || bccomp($data->quantity, '0', 10) <= 0) {
            return __('The quantity must be greater than zero.');
        }

        $decimals = strlen(explode('.', $data->quantity)[1] ?? '');

        if ($decimals > $unit->decimal_places) {
            return $unit->decimal_places === 0
                ? __('A quantity in :unit must be a whole number.', ['unit' => $unit->name])
                : __('A quantity in :unit can have at most :places decimal places.', ['unit' => $unit->name, 'places' => $unit->decimal_places]);
        }

        if ($data->unit_price !== null && preg_match('/^\d+(\.\d{1,2})?$/', $data->unit_price) !== 1) {
            return __('The estimated unit price must be zero or more, with at most 2 decimal places.');
        }

        return null;
    }
}
