<?php

declare(strict_types=1);

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\CreateProjectTaskCommand;
use App\Commands\ProjectManagement\DeleteProjectTaskCommand;
use App\Commands\ProjectManagement\ForceDeleteProjectTaskCommand;
use App\Commands\ProjectManagement\ReportProjectTaskCommand;
use App\Commands\ProjectManagement\RestoreProjectTaskCommand;
use App\Commands\ProjectManagement\ReviewProjectTaskCommand;
use App\Commands\ProjectManagement\UpdateProjectTaskCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\ProjectTaskReportRequest;
use App\Http\Requests\ProjectManagement\ProjectTaskReviewRequest;
use App\Http\Requests\ProjectManagement\ProjectTaskStoreRequest;
use App\Http\Requests\ProjectManagement\ProjectTaskUpdateRequest;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectTask;
use Illuminate\Http\RedirectResponse;

/**
 * A project's tasks, written from the Project Details page (owner,
 * 2026-12-26). It has no screen of its own: each write arrives from a dialog
 * on {@see ProjectController::show()} and answers `back()` with a toast.
 *
 * `{project}` resolves only inside the stage of the route
 * (`AppServiceProvider::configureRouteBindings()`), so a stale page, a
 * deleted project or another company's is a 404, and `{task}` is scoped to
 * that project, so another project's task is one too. The rules — only while
 * the project is open to writes, who may report or review — are the
 * commands'.
 */
class ProjectTaskController extends Controller
{
    use RespondsWithCommandResult;

    public function store(ProjectTaskStoreRequest $request, Project $project, CreateProjectTaskCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($project, $request->member(), $request->toData(), $request->user()), __('Task created.'));
    }

    public function update(ProjectTaskUpdateRequest $request, Project $project, ProjectTask $task, UpdateProjectTaskCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($task, $request->member(), $request->toData(), $request->extensionReason(), $request->user()), __('Task updated.'));
    }

    public function destroy(Project $project, ProjectTask $task, DeleteProjectTaskCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($task), __('Task deleted.'));
    }

    public function restore(Project $project, ProjectTask $task, RestoreProjectTaskCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($task), __('Task restored.'));
    }

    public function forceDelete(Project $project, ProjectTask $task, ForceDeleteProjectTaskCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($task), __('Task permanently deleted.'));
    }

    public function report(ProjectTaskReportRequest $request, Project $project, ProjectTask $task, ReportProjectTaskCommand $report): RedirectResponse
    {
        return $this->respond($report->handle($task, $request->body(), $request->files(), $request->user()), __('Report submitted.'));
    }

    public function review(ProjectTaskReviewRequest $request, Project $project, ProjectTask $task, ReviewProjectTaskCommand $review): RedirectResponse
    {
        $result = $review->handle($task, $request->accepted(), $request->reason(), $request->user());

        return $this->respond($result, $request->accepted() ? __('Task accepted.') : __('Task returned to the assignee.'));
    }
}
