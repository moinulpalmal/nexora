<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\CreateTenderProductCommand;
use App\Commands\ProjectManagement\DeleteTenderProductCommand;
use App\Commands\ProjectManagement\UpdateTenderProductCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\TenderProductRequest;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A project's tender product list, written from the Project Details page (owner,
 * 2026-12-23). It has no screen of its own: each write arrives from a dialog on
 * {@see ProjectController::show()} and answers `back()` with a toast.
 *
 * `{project}` resolves only inside the stage of the route
 * (`AppServiceProvider::configureRouteBindings()`) and `{tenderProduct}` is
 * scoped to it, so another project's or another company's line is a 404. The
 * rules — only while Upcoming, who of the team may write — are the commands'.
 */
class TenderProductController extends Controller
{
    use RespondsWithCommandResult;

    public function store(TenderProductRequest $request, Project $project, CreateTenderProductCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($project, $request->toData(), $request->user()), __('Tender product added.'));
    }

    public function update(TenderProductRequest $request, Project $project, TenderProduct $tenderProduct, UpdateTenderProductCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($tenderProduct, $request->toData(), $request->user()), __('Tender product updated.'));
    }

    public function destroy(Request $request, Project $project, TenderProduct $tenderProduct, DeleteTenderProductCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($tenderProduct, $request->user()), __('Tender product removed.'));
    }
}
