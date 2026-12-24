<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkDeleteCertificationCategoriesCommand;
use App\Commands\ProjectManagement\BulkForceDeleteCertificationCategoriesCommand;
use App\Commands\ProjectManagement\CreateCertificationCategoryCommand;
use App\Commands\ProjectManagement\DeleteCertificationCategoryCommand;
use App\Commands\ProjectManagement\ForceDeleteCertificationCategoryCommand;
use App\Commands\ProjectManagement\RestoreCertificationCategoryCommand;
use App\Commands\ProjectManagement\UpdateCertificationCategoryCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\CertificationCategoryIndexRequest;
use App\Http\Requests\ProjectManagement\CertificationCategoryRequest;
use App\Models\ProjectManagement\CertificationCategory;
use App\Queries\ProjectManagement\CertificationCategoryListQuery;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Settings → Certification Categories: a group-wide list (ARCHITECTURE.md §9.10),
 * a copy of {@see SupplierCategoryController} — certifications point here as
 * suppliers point there. The page works whether or not a company is selected.
 *
 * No spreadsheet import (owner, 2026-11-02); the standard categories are
 * seeded by `CertificationCategorySeeder`: the list is a handful of rows,
 * entered by hand.
 */
class CertificationCategoryController extends Controller
{
    use RespondsWithCommandResult;

    public function index(
        CertificationCategoryIndexRequest $request,
        CertificationCategoryListQuery $list,
        CertificationCategoryRepository $certificationCategories,
    ): Response {
        $filters = $request->filters();

        return Inertia::render('projects/settings/certification-categories/index', [
            'certificationCategories' => $list->handle($filters, $request->view() === 'trashed'),
            'statuses' => RecordStatus::options(),
            'sortable' => CertificationCategory::SORTABLE,
            'filterable' => CertificationCategory::FILTERABLE,
            'perPageOptions' => CertificationCategoryIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $certificationCategories->tabCounts(),
        ]);
    }

    public function store(CertificationCategoryRequest $request, CreateCertificationCategoryCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Certification category created.'));
    }

    public function update(CertificationCategoryRequest $request, CertificationCategory $certificationCategory, UpdateCertificationCategoryCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($certificationCategory, $request->toData()), __('Certification category updated.'));
    }

    public function destroy(CertificationCategory $certificationCategory, DeleteCertificationCategoryCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($certificationCategory), __('Certification category moved to Deleted.'));
    }

    public function restore(CertificationCategory $certificationCategory, RestoreCertificationCategoryCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($certificationCategory), __('Certification category restored.'));
    }

    public function forceDelete(CertificationCategory $certificationCategory, ForceDeleteCertificationCategoryCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($certificationCategory), __('Certification category permanently deleted.'));
    }

    /**
     * Delete the ticked categories (Active tab).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteCertificationCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count certification category moved to Deleted.|:count certification categories moved to Deleted.');
    }

    /**
     * Permanently delete the ticked categories (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteCertificationCategoriesCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count certification category permanently deleted.|:count certification categories permanently deleted.');
    }
}
