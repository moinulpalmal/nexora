<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\BulkDeleteCountriesCommand;
use App\Commands\Admin\BulkForceDeleteCountriesCommand;
use App\Commands\Admin\CreateCountryCommand;
use App\Commands\Admin\DeleteCountryCommand;
use App\Commands\Admin\ForceDeleteCountryCommand;
use App\Commands\Admin\RestoreCountryCommand;
use App\Commands\Admin\UpdateCountryCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Hrm\DesignationController;
use App\Http\Requests\Admin\CountryIndexRequest;
use App\Http\Requests\Admin\CountryRequest;
use App\Http\Requests\BulkRequest;
use App\Models\Admin\Country;
use App\Queries\Admin\CountryListQuery;
use App\Repositories\Admin\CountryRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin → Countries: a group-wide list, shaped as
 * {@see DesignationController} without the spreadsheet import — the ISO list
 * is seeded (owner, 2026-11-02). Every write arrives from a dialog on it and
 * answers `back()` with a toast.
 */
class CountryController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        CountryIndexRequest $request,
        CountryListQuery $list,
        CountryRepository $countries,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('admin/countries/index', [
            'countries' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => Country::SORTABLE,
            'filterable' => Country::FILTERABLE,
            'perPageOptions' => CountryIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $countries->tabCounts(),
        ]);
    }

    public function store(CountryRequest $request, CreateCountryCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Country created.'));
    }

    public function update(CountryRequest $request, Country $country, UpdateCountryCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($country, $request->toData()), __('Country updated.'));
    }

    public function destroy(Country $country, DeleteCountryCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($country), __('Country moved to Deleted.'));
    }

    public function restore(Country $country, RestoreCountryCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($country), __('Country restored.'));
    }

    public function forceDelete(Country $country, ForceDeleteCountryCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($country), __('Country permanently deleted.'));
    }

    /**
     * Delete the ticked countries (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteCountriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count country moved to Deleted.|:count countries moved to Deleted.');
    }

    /**
     * Permanently delete the ticked countries (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteCountriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count country permanently deleted.|:count countries permanently deleted.');
    }
}
