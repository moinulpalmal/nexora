<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteSuppliersCommand;
use App\Commands\ProjectManagement\BulkForceDeleteSuppliersCommand;
use App\Commands\ProjectManagement\CreateSupplierCommand;
use App\Commands\ProjectManagement\DeleteSupplierCommand;
use App\Commands\ProjectManagement\ForceDeleteSupplierCommand;
use App\Commands\ProjectManagement\RestoreSupplierCommand;
use App\Commands\ProjectManagement\UpdateSupplierCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\SupplierIndexRequest;
use App\Http\Requests\ProjectManagement\SupplierRequest;
use App\Models\ProjectManagement\Supplier;
use App\Queries\Admin\CountryOptionsQuery;
use App\Queries\ProjectManagement\CertificationCategoryOptionsQuery;
use App\Queries\ProjectManagement\CertificationOptionsQuery;
use App\Queries\ProjectManagement\SupplierCategoryOptionsQuery;
use App\Queries\ProjectManagement\SupplierListQuery;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Suppliers: the ERP's one supplier list, laid out as
 * {@see ClientController} — one index page with Active/Deleted tabs, every
 * write arriving from a dialog on it and answering `back()` with a toast.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10); the
 * categories offered are group-wide, as `Hrm\EmployeeController`'s
 * designations. With no company selected the page gets `company: null` and
 * draws a panel instead of the table.
 *
 * No spreadsheet import (owner, 2026-11-02): suppliers are entered by hand.
 */
class SupplierController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    public function index(
        SupplierIndexRequest $request,
        SupplierListQuery $list,
        SupplierRepository $suppliers,
        SupplierCategoryOptionsQuery $supplierCategoryOptions,
        CountryOptionsQuery $countryOptions,
        CertificationOptionsQuery $certificationOptions,
        CertificationCategoryOptionsQuery $certificationCategoryOptions,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/settings/suppliers/index', [
            'suppliers' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'categories' => $company === null ? [] : $supplierCategoryOptions->handle(),
            // Countries and certifications are group-wide catalogues (ARCHITECTURE.md
            // §9.10) and need no company to read; the guard is kept only so this page
            // ships nothing extra when there is no company to work in, matching
            // 'categories' above.
            'countries' => $company === null ? [] : $countryOptions->handle(),
            'certifications' => $company === null ? [] : $certificationOptions->handle(),
            'certificationCategories' => $company === null ? [] : $certificationCategoryOptions->handle(),
            'sortable' => Supplier::SORTABLE,
            'filterable' => Supplier::FILTERABLE,
            'perPageOptions' => SupplierIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $suppliers->tabCounts(),
        ]);
    }

    public function store(SupplierRequest $request, CreateSupplierCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a supplier.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Supplier created.'));
    }

    public function update(SupplierRequest $request, Supplier $supplier, UpdateSupplierCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($supplier, $request->toData()), __('Supplier updated.'));
    }

    public function destroy(Supplier $supplier, DeleteSupplierCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($supplier), __('Supplier moved to Deleted.'));
    }

    public function restore(Supplier $supplier, RestoreSupplierCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($supplier), __('Supplier restored.'));
    }

    public function forceDelete(Supplier $supplier, ForceDeleteSupplierCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($supplier), __('Supplier permanently deleted.'));
    }

    /**
     * Delete the ticked suppliers (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's supplier is
     * not found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteSuppliersCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count supplier moved to Deleted.|:count suppliers moved to Deleted.');
    }

    /**
     * Permanently delete the ticked suppliers (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteSuppliersCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count supplier permanently deleted.|:count suppliers permanently deleted.');
    }
}
