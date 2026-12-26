<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteProductsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteProductsCommand;
use App\Commands\ProjectManagement\CreateProductCommand;
use App\Commands\ProjectManagement\DeleteProductCommand;
use App\Commands\ProjectManagement\ForceDeleteProductCommand;
use App\Commands\ProjectManagement\RestoreProductCommand;
use App\Commands\ProjectManagement\UpdateProductCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\ProductIndexRequest;
use App\Http\Requests\ProjectManagement\ProductOptionsRequest;
use App\Http\Requests\ProjectManagement\ProductRequest;
use App\Models\ProjectManagement\Product;
use App\Queries\ProjectManagement\ProductCategoryOptionsQuery;
use App\Queries\ProjectManagement\ProductListQuery;
use App\Queries\ProjectManagement\ProductSearchQuery;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Products, laid out as {@see SupplierController} — one index page
 * with Active/Deleted tabs, every write arriving from a dialog on it and
 * answering `back()` with a toast.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10), the
 * categories offered included: unlike suppliers', product categories are
 * kept per company. With no company selected the page gets `company: null`
 * and draws a panel instead of the table.
 *
 * No spreadsheet import (owner, 2026-11-03): products are entered by hand.
 */
class ProductController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    /**
     * The products of one category, for the tender product dialog's second
     * combobox (owner, 2026-12-26).
     *
     * JSON, not a screen: `Combobox`'s `searchUrl` calls it with `?category=&q=`
     * and reads `{data: […]}` (ARCHITECTURE.md §8.5), so it is listed in
     * `config/training.php → ignore_routes`. Gated by the *project's* view
     * permission rather than the Products master's, so a project manager who
     * cannot open Projects → Settings → Products still gets a working picker.
     */
    public function options(ProductOptionsRequest $request, ProductSearchQuery $products): JsonResponse
    {
        return response()->json([
            'data' => $products->handle($request->integer('category'), (string) $request->string('q')),
        ]);
    }

    public function index(
        ProductIndexRequest $request,
        ProductListQuery $list,
        ProductRepository $products,
        ProductCategoryOptionsQuery $productCategoryOptions,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/settings/products/index', [
            'products' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'categories' => $company === null ? [] : $productCategoryOptions->handle(),
            'sortable' => Product::SORTABLE,
            'filterable' => Product::FILTERABLE,
            'perPageOptions' => ProductIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $products->tabCounts(),
        ]);
    }

    /**
     * With no company selected the request already fails — no category belongs
     * to "no company" — so the refusal below is the guard behind it, not the
     * message a person normally sees.
     */
    public function store(ProductRequest $request, CreateProductCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a product.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Product created.'));
    }

    public function update(ProductRequest $request, Product $product, UpdateProductCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($product, $request->toData()), __('Product updated.'));
    }

    public function destroy(Product $product, DeleteProductCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($product), __('Product moved to Deleted.'));
    }

    public function restore(Product $product, RestoreProductCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($product), __('Product restored.'));
    }

    public function forceDelete(Product $product, ForceDeleteProductCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($product), __('Product permanently deleted.'));
    }

    /**
     * Delete the ticked products (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's product is
     * not found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteProductsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count product moved to Deleted.|:count products moved to Deleted.');
    }

    /**
     * Permanently delete the ticked products (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteProductsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count product permanently deleted.|:count products permanently deleted.');
    }
}
