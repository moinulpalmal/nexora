<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteClientsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteClientsCommand;
use App\Commands\ProjectManagement\CreateClientCommand;
use App\Commands\ProjectManagement\DeleteClientCommand;
use App\Commands\ProjectManagement\ForceDeleteClientCommand;
use App\Commands\ProjectManagement\RestoreClientCommand;
use App\Commands\ProjectManagement\UpdateClientCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\ClientIndexRequest;
use App\Http\Requests\ProjectManagement\ClientRequest;
use App\Models\ProjectManagement\Client;
use App\Queries\ProjectManagement\ClientListQuery;
use App\Repositories\ProjectManagement\ClientRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Clients: the Projects module's first real screen, laid out as
 * `Hrm\DepartmentController` — one index page with Active/Deleted tabs, every
 * write arriving from a dialog on it and answering `back()` with a toast.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10):
 * `Client`'s scope sees to the list and to route-model binding (another
 * company's client is a 404), and the service stamps the company on create.
 * With no company selected the page gets `company: null` and draws a panel
 * instead of the table.
 *
 * No spreadsheet import (owner, 2026-11-02): clients are entered by hand.
 */
class ClientController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    public function index(
        ClientIndexRequest $request,
        ClientListQuery $list,
        ClientRepository $clients,
    ): Response {
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/settings/clients/index', [
            'clients' => $list->handle($filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'statuses' => RecordStatus::options(),
            'sortable' => Client::SORTABLE,
            'filterable' => Client::FILTERABLE,
            'perPageOptions' => ClientIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $clients->tabCounts(),
        ]);
    }

    public function store(ClientRequest $request, CreateClientCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a client.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Client created.'));
    }

    public function update(ClientRequest $request, Client $client, UpdateClientCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($client, $request->toData()), __('Client updated.'));
    }

    public function destroy(Client $client, DeleteClientCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($client), __('Client moved to Deleted.'));
    }

    public function restore(Client $client, RestoreClientCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($client), __('Client restored.'));
    }

    public function forceDelete(Client $client, ForceDeleteClientCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($client), __('Client permanently deleted.'));
    }

    /**
     * Delete the ticked clients (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's client is
     * not found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteClientsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count client moved to Deleted.|:count clients moved to Deleted.');
    }

    /**
     * Permanently delete the ticked clients (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteClientsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count client permanently deleted.|:count clients permanently deleted.');
    }
}
