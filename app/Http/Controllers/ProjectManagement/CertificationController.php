<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteCertificationsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteCertificationsCommand;
use App\Commands\ProjectManagement\CreateCertificationCommand;
use App\Commands\ProjectManagement\DeleteCertificationCommand;
use App\Commands\ProjectManagement\ForceDeleteCertificationCommand;
use App\Commands\ProjectManagement\RestoreCertificationCommand;
use App\Commands\ProjectManagement\UpdateCertificationCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\CertificationIndexRequest;
use App\Http\Requests\ProjectManagement\CertificationRequest;
use App\Models\ProjectManagement\Certification;
use App\Queries\ProjectManagement\CertificationCategoryOptionsQuery;
use App\Queries\ProjectManagement\CertificationListQuery;
use App\Repositories\ProjectManagement\CertificationRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Certifications: a group-wide catalogue of standards
 * (ARCHITECTURE.md §9.10), shaped as {@see TenderTypeController} with a
 * group-wide category offered as {@see SupplierController} offers supplier
 * categories. The page works whether or not a company is selected. Every
 * write arrives from a dialog on it and answers `back()` with a toast.
 *
 * No spreadsheet import (owner, 2026-11-02): the standard set is seeded by
 * `CertificationSeeder`, the rest entered by hand.
 */
class CertificationController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        CertificationIndexRequest $request,
        CertificationListQuery $list,
        CertificationRepository $certifications,
        CertificationCategoryOptionsQuery $certificationCategoryOptions,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('projects/settings/certifications/index', [
            'certifications' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'categories' => $certificationCategoryOptions->handle(),
            'sortable' => Certification::SORTABLE,
            'filterable' => Certification::FILTERABLE,
            'perPageOptions' => CertificationIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $certifications->tabCounts(),
        ]);
    }

    public function store(CertificationRequest $request, CreateCertificationCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Certification created.'));
    }

    public function update(CertificationRequest $request, Certification $certification, UpdateCertificationCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($certification, $request->toData()), __('Certification updated.'));
    }

    public function destroy(Certification $certification, DeleteCertificationCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($certification), __('Certification moved to Deleted.'));
    }

    public function restore(Certification $certification, RestoreCertificationCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($certification), __('Certification restored.'));
    }

    public function forceDelete(Certification $certification, ForceDeleteCertificationCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($certification), __('Certification permanently deleted.'));
    }

    /**
     * Delete the ticked certifications (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteCertificationsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count certification moved to Deleted.|:count certifications moved to Deleted.');
    }

    /**
     * Permanently delete the ticked certifications (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteCertificationsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count certification permanently deleted.|:count certifications permanently deleted.');
    }
}
