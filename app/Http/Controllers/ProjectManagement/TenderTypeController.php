<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteTenderTypesCommand;
use App\Commands\ProjectManagement\BulkForceDeleteTenderTypesCommand;
use App\Commands\ProjectManagement\CreateTenderTypeCommand;
use App\Commands\ProjectManagement\DeleteTenderTypeCommand;
use App\Commands\ProjectManagement\ForceDeleteTenderTypeCommand;
use App\Commands\ProjectManagement\RestoreTenderTypeCommand;
use App\Commands\ProjectManagement\UpdateTenderTypeCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\TenderTypeIndexRequest;
use App\Http\Requests\ProjectManagement\TenderTypeRequest;
use App\Models\ProjectManagement\TenderType;
use App\Queries\ProjectManagement\TenderTypeListQuery;
use App\Repositories\ProjectManagement\TenderTypeRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Tender Types: a group-wide list (ARCHITECTURE.md §9.10), shaped
 * as `Hrm\DesignationController` — the page works whether or not a company is
 * selected. Every write arrives from a dialog on it and answers `back()` with
 * a toast.
 *
 * No spreadsheet import (owner, 2026-11-02): the list is a handful of rows,
 * entered by hand.
 */
class TenderTypeController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        TenderTypeIndexRequest $request,
        TenderTypeListQuery $list,
        TenderTypeRepository $tenderTypes,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('projects/settings/tender-types/index', [
            'tenderTypes' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => TenderType::SORTABLE,
            'filterable' => TenderType::FILTERABLE,
            'perPageOptions' => TenderTypeIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $tenderTypes->tabCounts(),
        ]);
    }

    public function store(TenderTypeRequest $request, CreateTenderTypeCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Tender type created.'));
    }

    public function update(TenderTypeRequest $request, TenderType $tenderType, UpdateTenderTypeCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($tenderType, $request->toData()), __('Tender type updated.'));
    }

    public function destroy(TenderType $tenderType, DeleteTenderTypeCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($tenderType), __('Tender type moved to Deleted.'));
    }

    public function restore(TenderType $tenderType, RestoreTenderTypeCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($tenderType), __('Tender type restored.'));
    }

    public function forceDelete(TenderType $tenderType, ForceDeleteTenderTypeCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($tenderType), __('Tender type permanently deleted.'));
    }

    /**
     * Delete the ticked tender types (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteTenderTypesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count tender type moved to Deleted.|:count tender types moved to Deleted.');
    }

    /**
     * Permanently delete the ticked tender types (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteTenderTypesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count tender type permanently deleted.|:count tender types permanently deleted.');
    }
}
