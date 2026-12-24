<?php

namespace App\Http\Controllers\Hrm;

use App\Commands\Hrm\BulkDeleteDesignationsCommand;
use App\Commands\Hrm\BulkForceDeleteDesignationsCommand;
use App\Commands\Hrm\CreateDesignationCommand;
use App\Commands\Hrm\DeleteDesignationCommand;
use App\Commands\Hrm\ForceDeleteDesignationCommand;
use App\Commands\Hrm\RestoreDesignationCommand;
use App\Commands\Hrm\UpdateDesignationCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\Imports\DuplicateAction;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\Hrm\DesignationIndexRequest;
use App\Http\Requests\Hrm\DesignationRequest;
use App\Models\Hrm\Designation;
use App\Queries\Hrm\DesignationListQuery;
use App\Repositories\Hrm\DesignationRepository;
use App\Services\Imports\ImportField;
use App\Services\Imports\ImportRegistry;
use App\Services\Imports\ImportRunner;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HRM → Designations: a group-wide list (ARCHITECTURE.md §9.10), shaped as
 * {@see DepartmentController} without the company — the page works whether
 * or not a company is selected. Every write arrives from a dialog on it and
 * answers `back()` with a toast.
 */
class DesignationController extends Controller
{
    use RespondsWithCommandResult;

    private const string IMPORT_KEY = 'hrm.designations';

    public function __construct(
        protected ImportRegistry $importRegistry,
        protected ImportRunner $imports,
    ) {}

    public function index(
        DesignationIndexRequest $request,
        DesignationListQuery $list,
        DesignationRepository $designations,
    ): Response {
        $filters = $request->filters();

        // Built only for someone who can import, so a read-only role pays for
        // none of it.
        $canImport = (bool) $request->user()?->can('hrm.designations.import');

        return Inertia::render('hrm/designations/index', [
            'designations' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => Designation::SORTABLE,
            'filterable' => Designation::FILTERABLE,
            'perPageOptions' => DesignationIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $designations->tabCounts(),
            'importFields' => $canImport
                ? array_map(fn (ImportField $field): array => $field->toArray(), $this->importRegistry->resolve(self::IMPORT_KEY)->fields())
                : [],
            'duplicateActions' => $canImport ? DuplicateAction::options() : [],
            'maxFileSizeKb' => (int) config('sheet-import.limits.max_file_size_kb'),
            'pendingImport' => $canImport ? $this->imports->pendingFor($request->user(), self::IMPORT_KEY) : null,
        ]);
    }

    public function store(DesignationRequest $request, CreateDesignationCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Designation created.'));
    }

    public function update(DesignationRequest $request, Designation $designation, UpdateDesignationCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($designation, $request->toData()), __('Designation updated.'));
    }

    public function destroy(Designation $designation, DeleteDesignationCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($designation), __('Designation moved to Deleted.'));
    }

    public function restore(Designation $designation, RestoreDesignationCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($designation), __('Designation restored.'));
    }

    public function forceDelete(Designation $designation, ForceDeleteDesignationCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($designation), __('Designation permanently deleted.'));
    }

    /**
     * Delete the ticked designations (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteDesignationsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count designation moved to Deleted.|:count designations moved to Deleted.');
    }

    /**
     * Permanently delete the ticked designations (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteDesignationsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count designation permanently deleted.|:count designations permanently deleted.');
    }
}
