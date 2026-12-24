<?php

namespace App\Http\Controllers\Hrm;

use App\Commands\Hrm\BulkDeleteEmployeesCommand;
use App\Commands\Hrm\BulkForceDeleteEmployeesCommand;
use App\Commands\Hrm\CreateEmployeeCommand;
use App\Commands\Hrm\DeleteEmployeeCommand;
use App\Commands\Hrm\EmployeeAccountGuard;
use App\Commands\Hrm\ForceDeleteEmployeeCommand;
use App\Commands\Hrm\RestoreEmployeeCommand;
use App\Commands\Hrm\UpdateEmployeeCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\Imports\DuplicateAction;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\Hrm\EmployeeIndexRequest;
use App\Http\Requests\Hrm\EmployeeRequest;
use App\Http\Resources\Hrm\EmployeeResource;
use App\Models\Hrm\Employee;
use App\Queries\Hrm\DepartmentOptionsQuery;
use App\Queries\Hrm\DesignationOptionsQuery;
use App\Queries\Hrm\EmployeeListQuery;
use App\Repositories\Hrm\EmployeeRepository;
use App\Services\Admin\SelectedCompany;
use App\Services\Imports\ImportField;
use App\Services\Imports\ImportRegistry;
use App\Services\Imports\ImportRunner;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HRM → Employees, laid out as {@see DepartmentController}: one company-scoped
 * index page with Active/Deleted tabs, every write from a dialog on it,
 * answering `back()` with a toast (ARCHITECTURE.md §9.10).
 *
 * Two things the department list does not have. **The sign-in account**
 * (owner, 2026-10-29): a save that would close an account Admin will not let go
 * of is refused by {@see EmployeeAccountGuard} inside the
 * command, and this controller only forwards the sentence as a `warning`
 * toast. **The salary** is projected by
 * {@see EmployeeResource} only for an actor holding
 * `hrm.employees.view-compensation` — the column is absent from the props
 * otherwise, not merely hidden by the page.
 */
class EmployeeController extends Controller
{
    use RespondsWithCommandResult;

    private const string IMPORT_KEY = 'hrm.employees';

    public function __construct(
        protected SelectedCompany $selectedCompany,
        protected ImportRegistry $importRegistry,
        protected ImportRunner $imports,
    ) {}

    public function index(
        EmployeeIndexRequest $request,
        EmployeeListQuery $list,
        EmployeeRepository $employees,
        DepartmentOptionsQuery $departments,
        DesignationOptionsQuery $designations,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();
        $canSeeCompensation = (bool) $request->user()?->can('hrm.employees.view-compensation');

        // Built only for someone who can import, so a read-only role pays for
        // none of it.
        $canImport = $company !== null && (bool) $request->user()?->can('hrm.employees.import');

        return Inertia::render('hrm/employees/index', [
            'employees' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'departments' => $company === null ? [] : $departments->handle(),
            'designations' => $company === null ? [] : $designations->handle(),
            'canSeeCompensation' => $canSeeCompensation,
            'sortable' => Employee::SORTABLE,
            'filterable' => Employee::FILTERABLE,
            'perPageOptions' => EmployeeIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $employees->tabCounts(),
            'importFields' => $canImport
                ? array_map(fn (ImportField $field): array => $field->toArray(), $this->importRegistry->resolve(self::IMPORT_KEY)->fields())
                : [],
            'duplicateActions' => $canImport ? DuplicateAction::options() : [],
            'maxFileSizeKb' => (int) config('sheet-import.limits.max_file_size_kb'),
            'pendingImport' => $canImport ? $this->imports->pendingFor($request->user(), self::IMPORT_KEY) : null,
        ]);
    }

    public function store(EmployeeRequest $request, CreateEmployeeCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding an employee.'));
        }

        $result = $create->handle(
            $companyId,
            $request->toData(),
            $request->wantsApplicationUser(),
            $request->temporaryPassword(),
        );

        return $this->respond($result, __('Employee created.'));
    }

    public function update(EmployeeRequest $request, Employee $employee, UpdateEmployeeCommand $update): RedirectResponse
    {
        $result = $update->handle(
            $employee,
            $request->toData(),
            $request->wantsApplicationUser(),
            $request->temporaryPassword(),
        );

        return $this->respond($result, __('Employee updated.'));
    }

    public function destroy(Employee $employee, DeleteEmployeeCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($employee), __('Employee moved to Deleted.'));
    }

    public function restore(Employee $employee, RestoreEmployeeCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($employee), $employee->user_id === null
            ? __('Employee restored.')
            : __('Employee restored. Their sign-in account stays inactive until you tick Application user again.'));
    }

    public function forceDelete(Employee $employee, ForceDeleteEmployeeCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($employee), __('Employee permanently deleted.'));
    }

    /**
     * Delete the ticked employees (Active tab). The model's scope confines the
     * query to the selected company (§9.10); an employee whose account may not
     * be closed is kept back, and its reason reported.
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteEmployeesCommand $bulkDelete): RedirectResponse
    {
        return $this->respondToBulk(
            $bulkDelete->handle($request->ids()),
            ':count employee moved to Deleted.|:count employees moved to Deleted.',
        );
    }

    /**
     * Permanently delete the ticked employees (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteEmployeesCommand $bulkForceDelete): RedirectResponse
    {
        return $this->respondToBulk(
            $bulkForceDelete->handle($request->ids()),
            ':count employee permanently deleted.|:count employees permanently deleted.',
        );
    }
}
