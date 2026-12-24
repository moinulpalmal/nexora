<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteUnitsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteUnitsCommand;
use App\Commands\ProjectManagement\CreateUnitCommand;
use App\Commands\ProjectManagement\DeleteUnitCommand;
use App\Commands\ProjectManagement\ForceDeleteUnitCommand;
use App\Commands\ProjectManagement\RestoreUnitCommand;
use App\Commands\ProjectManagement\UpdateUnitCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\UnitIndexRequest;
use App\Http\Requests\ProjectManagement\UnitRequest;
use App\Models\ProjectManagement\Unit;
use App\Queries\ProjectManagement\UnitListQuery;
use App\Repositories\ProjectManagement\UnitRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Units of Measure: a group-wide list (ARCHITECTURE.md §9.10),
 * shaped as `TenderTypeController` — the page works whether or not a company
 * is selected. Every write arrives from a dialog on it and answers `back()`
 * with a toast.
 *
 * No spreadsheet import (owner, 2026-11-02): the list is a few dozen rows,
 * seeded by `UnitSeeder` and added to by hand.
 */
class UnitController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        UnitIndexRequest $request,
        UnitListQuery $list,
        UnitRepository $units,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('projects/settings/units/index', [
            'units' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => Unit::SORTABLE,
            'filterable' => Unit::FILTERABLE,
            'perPageOptions' => UnitIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $units->tabCounts(),
        ]);
    }

    public function store(UnitRequest $request, CreateUnitCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Unit created.'));
    }

    public function update(UnitRequest $request, Unit $unit, UpdateUnitCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($unit, $request->toData()), __('Unit updated.'));
    }

    public function destroy(Unit $unit, DeleteUnitCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($unit), __('Unit moved to Deleted.'));
    }

    public function restore(Unit $unit, RestoreUnitCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($unit), __('Unit restored.'));
    }

    public function forceDelete(Unit $unit, ForceDeleteUnitCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($unit), __('Unit permanently deleted.'));
    }

    /**
     * Delete the ticked units (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteUnitsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count unit moved to Deleted.|:count units moved to Deleted.');
    }

    /**
     * Permanently delete the ticked units (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteUnitsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count unit permanently deleted.|:count units permanently deleted.');
    }
}
