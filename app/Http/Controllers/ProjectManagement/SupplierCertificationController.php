<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\CreateSupplierCertificationCommand;
use App\Commands\ProjectManagement\DeleteSupplierCertificationCommand;
use App\Commands\ProjectManagement\RecordSupplierCertificateAccessCommand;
use App\Commands\ProjectManagement\RemoveSupplierCertificationFileCommand;
use App\Commands\ProjectManagement\UpdateSupplierCertificationCommand;
use App\Commands\ProjectManagement\UploadSupplierCertificationFilesCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\Admin\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\SupplierCertificationFilesRequest;
use App\Http\Requests\ProjectManagement\SupplierCertificationRequest;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Queries\ProjectManagement\SupplierCertificationListQuery;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A supplier's held certifications and their files, managed from the
 * Certifications dialog on Projects → Settings → Suppliers (owner,
 * 2026-12-26), as {@see TenderDocumentController} serves a project's tender
 * checklist. It has no screen of its own.
 *
 * `{supplier}` resolves even when soft-deleted for the three read routes
 * (`withTrashed()` in `routes/projects.php`), so the dialog opens read-only
 * from the Deleted tab; `{supplierCertification}` and `{file}` are scoped to
 * their parents via `scopeBindings()`, so another supplier's or another
 * company's is a 404. Every route is gated by the supplier's own `view` or
 * `update` permission — this is not a separate resource — so the controller
 * itself makes no permission check.
 */
class SupplierCertificationController extends Controller
{
    use RespondsWithCommandResult;

    public function index(Supplier $supplier, SupplierCertificationListQuery $list): JsonResponse
    {
        return response()->json(['certifications' => $list->handle($supplier)]);
    }

    public function store(SupplierCertificationRequest $request, Supplier $supplier, CreateSupplierCertificationCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($supplier, $request->toData()), __('Certification added.'));
    }

    public function update(SupplierCertificationRequest $request, Supplier $supplier, SupplierCertification $supplierCertification, UpdateSupplierCertificationCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($supplierCertification, $request->toData()), __('Certification updated.'));
    }

    public function destroy(Supplier $supplier, SupplierCertification $supplierCertification, DeleteSupplierCertificationCommand $delete): RedirectResponse
    {
        $supplierCertification->load(['files', 'certification']);

        return $this->respond($delete->handle($supplierCertification), __('Certification removed.'));
    }

    public function storeFiles(SupplierCertificationFilesRequest $request, Supplier $supplier, SupplierCertification $supplierCertification, UploadSupplierCertificationFilesCommand $upload): RedirectResponse
    {
        $result = $upload->handle($supplierCertification, $request->uploads());

        return $this->respond($result, trans_choice(':count file uploaded.|:count files uploaded.', $result->done, ['count' => $result->done]));
    }

    public function destroyFile(Supplier $supplier, SupplierCertification $supplierCertification, SupplierCertificationFile $file, RemoveSupplierCertificationFileCommand $remove): RedirectResponse
    {
        return $this->respond($remove->handle($file), __('File removed.'));
    }

    /**
     * Open a file in the viewer — an image or a PDF, shown inline. A DOCX is
     * refused (the viewer offers a download instead). The view is recorded on
     * the supplier's history.
     */
    public function showFile(Supplier $supplier, SupplierCertification $supplierCertification, SupplierCertificationFile $file, ProjectFileStorage $storage, RecordSupplierCertificateAccessCommand $record): StreamedResponse
    {
        abort_unless($file->isViewable(), 415, __('This type of file cannot be shown in the browser. Download it instead.'));

        $record->handle($file, AuditEvent::SupplierCertificateViewed);

        return $storage->response($file->path, $file->original_name, $file->mime, inline: true);
    }

    public function downloadFile(Supplier $supplier, SupplierCertification $supplierCertification, SupplierCertificationFile $file, ProjectFileStorage $storage, RecordSupplierCertificateAccessCommand $record): StreamedResponse
    {
        $record->handle($file, AuditEvent::SupplierCertificateDownloaded);

        return $storage->response($file->path, $file->original_name, $file->mime, inline: false);
    }
}
