<?php

namespace App\Http\Controllers\Hrm;

use App\Commands\CommandResult;
use App\Commands\Hrm\BulkDeleteDepartmentsCommand;
use App\Commands\Hrm\BulkForceDeleteDepartmentsCommand;
use App\Commands\Hrm\CreateDepartmentCommand;
use App\Commands\Hrm\DeleteDepartmentCommand;
use App\Commands\Hrm\ForceDeleteDepartmentCommand;
use App\Commands\Hrm\RestoreDepartmentCommand;
use App\Commands\Hrm\UpdateDepartmentCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\Imports\DuplicateAction;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\Hrm\DepartmentIndexRequest;
use App\Http\Requests\Hrm\DepartmentRequest;
use App\Models\Hrm\Department;
use App\Queries\Hrm\DepartmentListQuery;
use App\Repositories\Hrm\DepartmentRepository;
use App\Services\Admin\SelectedCompany;
use App\Services\Imports\ImportField;
use App\Services\Imports\ImportRegistry;
use App\Services\Imports\ImportRunner;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HRM → Departments: the first company-scoped list (ARCHITECTURE.md §9.10) and
 * the reference surface for the command/query shape (§7).
 *
 * Every action here is two lines: hand the work to a query or a command, then
 * map its {@see CommandResult} to a toast. No rule is decided in
 * this class — the guards live in the commands, so a later API cannot skip
 * them (§9.1).
 *
 * Every query is the selected company's: `Department`'s scope sees to the list
 * and to route-model binding (another company's department is a 404), and the
 * create command stamps the company. With no company selected the page gets
 * `company: null` and draws a panel instead of the table.
 */
class DepartmentController extends Controller
{
    use RespondsWithCommandResult;

    private const string IMPORT_KEY = 'hrm.departments';

    public function __construct(
        protected SelectedCompany $selectedCompany,
        protected ImportRegistry $importRegistry,
        protected ImportRunner $imports,
    ) {}

    public function index(
        DepartmentIndexRequest $request,
        DepartmentListQuery $list,
        DepartmentRepository $departments,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        // Built only for someone who can import, so a read-only role pays for
        // none of it.
        $canImport = $company !== null && (bool) $request->user()?->can('hrm.departments.import');

        return Inertia::render('hrm/departments/index', [
            'departments' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'sortable' => Department::SORTABLE,
            'filterable' => Department::FILTERABLE,
            'perPageOptions' => DepartmentIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $departments->tabCounts(),
            'importFields' => $canImport
                ? array_map(fn (ImportField $field): array => $field->toArray(), $this->importRegistry->resolve(self::IMPORT_KEY)->fields())
                : [],
            'duplicateActions' => $canImport ? DuplicateAction::options() : [],
            'maxFileSizeKb' => (int) config('sheet-import.limits.max_file_size_kb'),
            'pendingImport' => $canImport ? $this->imports->pendingFor($request->user(), self::IMPORT_KEY) : null,
        ]);
    }

    public function store(DepartmentRequest $request, CreateDepartmentCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a department.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Department created.'));
    }

    public function update(DepartmentRequest $request, Department $department, UpdateDepartmentCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($department, $request->toData()), __('Department updated.'));
    }

    public function destroy(Department $department, DeleteDepartmentCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($department), __('Department moved to Deleted.'));
    }

    public function restore(Department $department, RestoreDepartmentCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($department), __('Department restored.'));
    }

    public function forceDelete(Department $department, ForceDeleteDepartmentCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($department), __('Department permanently deleted.'));
    }

    public function bulkDestroy(BulkRequest $request, BulkDeleteDepartmentsCommand $bulkDelete): RedirectResponse
    {
        return $this->respondToBulk(
            $bulkDelete->handle($request->ids()),
            ':count department moved to Deleted.|:count departments moved to Deleted.',
        );
    }

    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteDepartmentsCommand $bulkForceDelete): RedirectResponse
    {
        return $this->respondToBulk(
            $bulkForceDelete->handle($request->ids()),
            ':count department permanently deleted.|:count departments permanently deleted.',
        );
    }
}
