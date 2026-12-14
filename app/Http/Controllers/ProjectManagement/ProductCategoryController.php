<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteProductCategoriesCommand;
use App\Commands\ProjectManagement\BulkForceDeleteProductCategoriesCommand;
use App\Commands\ProjectManagement\CreateProductCategoryCommand;
use App\Commands\ProjectManagement\DeleteProductCategoryCommand;
use App\Commands\ProjectManagement\ForceDeleteProductCategoryCommand;
use App\Commands\ProjectManagement\RestoreProductCategoryCommand;
use App\Commands\ProjectManagement\UpdateProductCategoryCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\ProductCategoryIndexRequest;
use App\Http\Requests\ProjectManagement\ProductCategoryRequest;
use App\Models\ProjectManagement\ProductCategory;
use App\Queries\ProjectManagement\ProductCategoryListQuery;
use App\Repositories\ProjectManagement\ProductCategoryRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Product Categories, laid out as `ClientController` — one index
 * page with Active/Deleted tabs, every write arriving from a dialog on it and
 * answering `back()` with a toast.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10): the
 * model's scope sees to the list and to route-model binding (another company's
 * category is a 404), and the service stamps the company on create. With no
 * company selected the page gets `company: null` and draws a panel instead of
 * the table.
 *
 * No spreadsheet import (owner, 2026-11-03): every company starts with the
 * starter set, and the rest are entered by hand.
 */
class ProductCategoryController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    public function index(
        ProductCategoryIndexRequest $request,
        ProductCategoryListQuery $list,
        ProductCategoryRepository $productCategories,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/settings/product-categories/index', [
            'categories' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'sortable' => ProductCategory::SORTABLE,
            'filterable' => ProductCategory::FILTERABLE,
            'perPageOptions' => ProductCategoryIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $productCategories->tabCounts(),
        ]);
    }

    public function store(ProductCategoryRequest $request, CreateProductCategoryCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a product category.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Product category created.'));
    }

    public function update(ProductCategoryRequest $request, ProductCategory $productCategory, UpdateProductCategoryCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($productCategory, $request->toData()), __('Product category updated.'));
    }

    public function destroy(ProductCategory $productCategory, DeleteProductCategoryCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($productCategory), __('Product category moved to Deleted.'));
    }

    public function restore(ProductCategory $productCategory, RestoreProductCategoryCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($productCategory), __('Product category restored.'));
    }

    public function forceDelete(ProductCategory $productCategory, ForceDeleteProductCategoryCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($productCategory), __('Product category permanently deleted.'));
    }

    /**
     * Delete the ticked categories (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's category is
     * not found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteProductCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count product category moved to Deleted.|:count product categories moved to Deleted.');
    }

    /**
     * Permanently delete the ticked categories (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteProductCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count product category permanently deleted.|:count product categories permanently deleted.');
    }
}
