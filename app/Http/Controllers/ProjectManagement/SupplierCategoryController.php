<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteSupplierCategoriesCommand;
use App\Commands\ProjectManagement\BulkForceDeleteSupplierCategoriesCommand;
use App\Commands\ProjectManagement\CreateSupplierCategoryCommand;
use App\Commands\ProjectManagement\DeleteSupplierCategoryCommand;
use App\Commands\ProjectManagement\ForceDeleteSupplierCategoryCommand;
use App\Commands\ProjectManagement\RestoreSupplierCategoryCommand;
use App\Commands\ProjectManagement\UpdateSupplierCategoryCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\SupplierCategoryIndexRequest;
use App\Http\Requests\ProjectManagement\SupplierCategoryRequest;
use App\Models\ProjectManagement\SupplierCategory;
use App\Queries\ProjectManagement\SupplierCategoryListQuery;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Supplier Categories: a group-wide list (ARCHITECTURE.md §9.10),
 * shaped as {@see TenderTypeController} with the deletion guard of
 * `Hrm\DesignationController` — suppliers point here. The page works whether
 * or not a company is selected.
 *
 * No spreadsheet import (owner, 2026-11-02): the list is a handful of rows,
 * entered by hand.
 */
class SupplierCategoryController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        SupplierCategoryIndexRequest $request,
        SupplierCategoryListQuery $list,
        SupplierCategoryRepository $supplierCategories,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('projects/settings/supplier-categories/index', [
            'supplierCategories' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => SupplierCategory::SORTABLE,
            'filterable' => SupplierCategory::FILTERABLE,
            'perPageOptions' => SupplierCategoryIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $supplierCategories->tabCounts(),
        ]);
    }

    public function store(SupplierCategoryRequest $request, CreateSupplierCategoryCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Supplier category created.'));
    }

    public function update(SupplierCategoryRequest $request, SupplierCategory $supplierCategory, UpdateSupplierCategoryCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($supplierCategory, $request->toData()), __('Supplier category updated.'));
    }

    public function destroy(SupplierCategory $supplierCategory, DeleteSupplierCategoryCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($supplierCategory), __('Supplier category moved to Deleted.'));
    }

    public function restore(SupplierCategory $supplierCategory, RestoreSupplierCategoryCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($supplierCategory), __('Supplier category restored.'));
    }

    public function forceDelete(SupplierCategory $supplierCategory, ForceDeleteSupplierCategoryCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($supplierCategory), __('Supplier category permanently deleted.'));
    }

    /**
     * Delete the ticked categories (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteSupplierCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count supplier category moved to Deleted.|:count supplier categories moved to Deleted.');
    }

    /**
     * Permanently delete the ticked categories (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteSupplierCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count supplier category permanently deleted.|:count supplier categories permanently deleted.');
    }
}
