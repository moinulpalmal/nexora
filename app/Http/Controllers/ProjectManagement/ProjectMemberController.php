<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\AddProjectMembersCommand;
use App\Commands\ProjectManagement\RemoveProjectMemberCommand;
use App\Commands\ProjectManagement\UpdateProjectMemberCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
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
 * project, so another project's member is one too. The rules — a closed
 * project's team is read-only, the manager is not a member — are the commands'.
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

    public function destroy(Project $project, ProjectMember $member, RemoveProjectMemberCommand $remove): RedirectResponse
    {
        return $this->respond($remove->handle($member), __('Member removed from the team.'));
    }
}
