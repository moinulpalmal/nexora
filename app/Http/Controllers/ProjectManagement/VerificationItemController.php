<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteVerificationItemsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteVerificationItemsCommand;
use App\Commands\ProjectManagement\CreateVerificationItemCommand;
use App\Commands\ProjectManagement\DeleteVerificationItemCommand;
use App\Commands\ProjectManagement\ForceDeleteVerificationItemCommand;
use App\Commands\ProjectManagement\RestoreVerificationItemCommand;
use App\Commands\ProjectManagement\UpdateVerificationItemCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\VerificationItemIndexRequest;
use App\Http\Requests\ProjectManagement\VerificationItemRequest;
use App\Models\ProjectManagement\VerificationItem;
use App\Queries\ProjectManagement\VerificationItemListQuery;
use App\Repositories\ProjectManagement\VerificationItemRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Verification Items, laid out as `ProductCategoryController` — one
 * index page with Active/Deleted tabs, every write arriving from a dialog on it
 * and answering `back()` with a toast.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10): the
 * model's scope sees to the list and to route-model binding (another company's
 * item is a 404), and the service stamps the company on create. With no
 * company selected the page gets `company: null` and draws a panel instead of
 * the table.
 *
 * Nothing references an item yet, so no delete is refused, and bulk deletes
 * answer `success` as `ClientController` does. No spreadsheet import (owner,
 * 2026-11-03): items are entered by hand.
 */
class VerificationItemController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    public function index(
        VerificationItemIndexRequest $request,
        VerificationItemListQuery $list,
        VerificationItemRepository $verificationItems,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/settings/verification-items/index', [
            'items' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'sortable' => VerificationItem::SORTABLE,
            'filterable' => VerificationItem::FILTERABLE,
            'perPageOptions' => VerificationItemIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $verificationItems->tabCounts(),
        ]);
    }

    public function store(VerificationItemRequest $request, CreateVerificationItemCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a verification item.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Verification item created.'));
    }

    public function update(VerificationItemRequest $request, VerificationItem $verificationItem, UpdateVerificationItemCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($verificationItem, $request->toData()), __('Verification item updated.'));
    }

    public function destroy(VerificationItem $verificationItem, DeleteVerificationItemCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($verificationItem), __('Verification item moved to Deleted.'));
    }

    public function restore(VerificationItem $verificationItem, RestoreVerificationItemCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($verificationItem), __('Verification item restored.'));
    }

    public function forceDelete(VerificationItem $verificationItem, ForceDeleteVerificationItemCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($verificationItem), __('Verification item permanently deleted.'));
    }

    /**
     * Delete the ticked items (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's item is not
     * found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteVerificationItemsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count verification item moved to Deleted.|:count verification items moved to Deleted.');
    }

    /**
     * Permanently delete the ticked items (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteVerificationItemsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count verification item permanently deleted.|:count verification items permanently deleted.');
    }
}
