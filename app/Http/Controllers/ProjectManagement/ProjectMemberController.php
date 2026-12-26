<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\ActivateProjectMemberCommand;
use App\Commands\ProjectManagement\AddProjectMembersCommand;
use App\Commands\ProjectManagement\DeactivateProjectMemberCommand;
use App\Commands\ProjectManagement\UpdateProjectMemberCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectManagement\ProjectMemberDeactivateRequest;
use App\Http\Requests\ProjectManagement\ProjectMembersStoreRequest;
use App\Http\Requests\ProjectManagement\ProjectMemberUpdateRequest;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Http\RedirectResponse;

/**
 * A project's team, written from the Project Details page (owner, 2026-12-23).
 * It has no screen of its own: each write arrives from a dialog on
 * {@see ProjectController::show()} and answers `back()` with a toast.
 *
 * `{project}` resolves only inside the stage of the route
 * (`AppServiceProvider::configureRouteBindings()`), so a stale page, a deleted
 * project or another company's is a 404, and `{member}` is scoped to that
 * project, so another project's member is one too. **A member is
 * deactivated, never deleted** (owner, 2026-12-26) — the rules, including the
 * successor transfer, are the commands'.
 */
class ProjectMemberController extends Controller
{
    use RespondsWithCommandResult;

    public function store(ProjectMembersStoreRequest $request, Project $project, AddProjectMembersCommand $add): RedirectResponse
    {
        $result = $add->handle($project, $request->toData());

        return $this->respond($result, trans_choice(':count member added to the team.|:count members added to the team.', $result->done, ['count' => $result->done]));
    }

    public function update(ProjectMemberUpdateRequest $request, Project $project, ProjectMember $member, UpdateProjectMemberCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($member, $request->role()), __('Role updated.'));
    }

    public function deactivate(ProjectMemberDeactivateRequest $request, Project $project, ProjectMember $member, DeactivateProjectMemberCommand $deactivate): RedirectResponse
    {
        $successorId = $request->successorId();
        $successor = $successorId !== null ? ProjectMember::query()->find($successorId) : null;

        return $this->respond($deactivate->handle($member, $successor, $request->user()), __('Member deactivated.'));
    }

    public function activate(Project $project, ProjectMember $member, ActivateProjectMemberCommand $activate): RedirectResponse
    {
        return $this->respond($activate->handle($member), __('Member activated.'));
    }
}
