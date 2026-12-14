<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\BulkDeleteCompaniesCommand;
use App\Commands\Admin\BulkForceDeleteCompaniesCommand;
use App\Commands\Admin\CreateCompanyCommand;
use App\Commands\Admin\DeleteCompanyCommand;
use App\Commands\Admin\ForceDeleteCompanyCommand;
use App\Commands\Admin\RestoreCompanyCommand;
use App\Commands\Admin\UpdateCompanyCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyIndexRequest;
use App\Http\Requests\Admin\CompanyRequest;
use App\Http\Requests\BulkRequest;
use App\Models\Admin\Company;
use App\Queries\Admin\CompanyListQuery;
use App\Repositories\Admin\CompanyRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin → Companies: one index page with Active/Deleted tabs, as Users; every
 * write arrives from a dialog on it and answers `back()` with a toast
 * (ARCHITECTURE.md §8.6).
 *
 * The deletion guard is `Commands\Admin\CompanyDeletionGuard`'s: the commands
 * refuse with it, and the list carries the same sentence per row so a person
 * sees what to clear before clicking.
 */
class CompanyController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        CompanyIndexRequest $request,
        CompanyListQuery $list,
        CompanyRepository $companies,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('admin/companies/index', [
            'companies' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => Company::SORTABLE,
            'filterable' => Company::FILTERABLE,
            'perPageOptions' => CompanyIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $companies->tabCounts(),
        ]);
    }

    public function store(CompanyRequest $request, CreateCompanyCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Company created.'));
    }

    public function update(CompanyRequest $request, Company $company, UpdateCompanyCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($company, $request->toData()), __('Company updated.'));
    }

    public function destroy(Company $company, DeleteCompanyCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($company), __('Company moved to Deleted.'));
    }

    public function restore(Company $company, RestoreCompanyCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($company), __('Company restored.'));
    }

    public function forceDelete(Company $company, ForceDeleteCompanyCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($company), __('Company permanently deleted.'));
    }

    /**
     * Delete the ticked companies (Active tab). Ids already deleted or gone are
     * not found and not counted.
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteCompaniesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk(
            $bulk->handle($request->ids()),
            ':count company moved to Deleted.|:count companies moved to Deleted.',
        );
    }

    /**
     * Permanently delete the ticked companies (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteCompaniesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk(
            $bulk->handle($request->ids()),
            ':count company permanently deleted.|:count companies permanently deleted.',
        );
    }
}
