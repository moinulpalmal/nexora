<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\CreateTenderDocumentCommand;
use App\Commands\ProjectManagement\DeleteTenderDocumentCommand;
use App\Commands\ProjectManagement\RecordTenderDocumentFileAccessCommand;
use App\Commands\ProjectManagement\RemoveTenderDocumentFileCommand;
use App\Commands\ProjectManagement\UpdateTenderDocumentCommand;
use App\Commands\ProjectManagement\UploadTenderDocumentFilesCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\Admin\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\TenderDocumentFilesRequest;
use App\Http\Requests\ProjectManagement\TenderDocumentRequest;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Services\ProjectManagement\TenderDocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A project's tender documents, written from the Project Details page (owner,
 * 2026-12-23). It has no screen of its own: each write arrives from a dialog on
 * {@see ProjectController::show()} and answers `back()` with a toast.
 *
 * `{project}` resolves only inside the stage of the route (and, for the two file
 * reads, in any stage — see `AppServiceProvider::configureRouteBindings()`), and
 * `{tenderDocument}` and `{file}` are scoped to their parents, so another
 * project's, another document's or another company's is a 404. The rules — only
 * while Upcoming, who may upload — are the commands'.
 */
class TenderDocumentController extends Controller
{
    use RespondsWithCommandResult;

    public function store(TenderDocumentRequest $request, Project $project, CreateTenderDocumentCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($project, $request->toData(), $request->user()), __('Tender document added.'));
    }

    public function update(TenderDocumentRequest $request, Project $project, TenderDocument $tenderDocument, UpdateTenderDocumentCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($tenderDocument, $request->toData(), $request->user()), __('Tender document updated.'));
    }

    public function destroy(Project $project, TenderDocument $tenderDocument, DeleteTenderDocumentCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($tenderDocument), __('Tender document removed.'));
    }

    public function storeFiles(TenderDocumentFilesRequest $request, Project $project, TenderDocument $tenderDocument, UploadTenderDocumentFilesCommand $upload): RedirectResponse
    {
        $result = $upload->handle($tenderDocument, $request->uploads(), $request->user());

        return $this->respond($result, trans_choice(':count file uploaded.|:count files uploaded.', $result->done, ['count' => $result->done]));
    }

    public function destroyFile(Request $request, Project $project, TenderDocument $tenderDocument, TenderDocumentFile $file, RemoveTenderDocumentFileCommand $remove): RedirectResponse
    {
        return $this->respond($remove->handle($file, $request->user()), __('File removed.'));
    }

    /**
     * Open a file in the viewer — an image or a PDF, shown inline. A DOCX is
     * refused (the viewer offers a download instead). The view is recorded on the
     * project's history.
     */
    public function showFile(Project $project, TenderDocument $tenderDocument, TenderDocumentFile $file, TenderDocumentStorage $storage, RecordTenderDocumentFileAccessCommand $record): StreamedResponse
    {
        abort_unless($file->isViewable(), 415, __('This type of file cannot be shown in the browser. Download it instead.'));

        $record->handle($file, AuditEvent::TenderDocumentViewed);

        return $storage->response($file->path, $file->original_name, $file->mime, inline: true);
    }

    public function downloadFile(Project $project, TenderDocument $tenderDocument, TenderDocumentFile $file, TenderDocumentStorage $storage, RecordTenderDocumentFileAccessCommand $record): StreamedResponse
    {
        $record->handle($file, AuditEvent::TenderDocumentDownloaded);

        return $storage->response($file->path, $file->original_name, $file->mime, inline: false);
    }
}
