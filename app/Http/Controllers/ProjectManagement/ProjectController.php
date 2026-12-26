<?php

namespace App\Http\Controllers\ProjectManagement;

use App\Commands\ProjectManagement\BulkChangeProjectStageCommand;
use App\Commands\ProjectManagement\BulkDeleteProjectsCommand;
use App\Commands\ProjectManagement\BulkForceDeleteProjectsCommand;
use App\Commands\ProjectManagement\ChangeProjectStageCommand;
use App\Commands\ProjectManagement\CreateProjectCommand;
use App\Commands\ProjectManagement\DeleteProjectCommand;
use App\Commands\ProjectManagement\ForceDeleteProjectCommand;
use App\Commands\ProjectManagement\ProjectTaskGateGuard;
use App\Commands\ProjectManagement\RestoreProjectCommand;
use App\Commands\ProjectManagement\TenderProductGuard;
use App\Commands\ProjectManagement\UpdateProjectCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkRequest;
use App\Http\Requests\ProjectManagement\ProjectBulkStageRequest;
use App\Http\Requests\ProjectManagement\ProjectIndexRequest;
use App\Http\Requests\ProjectManagement\ProjectRequest;
use App\Http\Requests\ProjectManagement\ProjectStageRequest;
use App\Models\ProjectManagement\Project;
use App\Queries\ProjectManagement\ClientOptionsQuery;
use App\Queries\ProjectManagement\CurrencyOptionsQuery;
use App\Queries\ProjectManagement\ManagerOptionsQuery;
use App\Queries\ProjectManagement\ProductCategoryOptionsQuery;
use App\Queries\ProjectManagement\ProjectDetailsQuery;
use App\Queries\ProjectManagement\ProjectListQuery;
use App\Queries\ProjectManagement\ProjectMemberOptionsQuery;
use App\Queries\ProjectManagement\ProjectTasksQuery;
use App\Queries\ProjectManagement\ProjectTeamQuery;
use App\Queries\ProjectManagement\TenderDocumentsQuery;
use App\Queries\ProjectManagement\TenderProductsQuery;
use App\Queries\ProjectManagement\TenderTypeOptionsQuery;
use App\Queries\ProjectManagement\UnitOptionsQuery;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Services\Admin\SelectedCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Projects → Management → the six stage lists (owner, 2026-12-22): Upcoming,
 * Evaluation, Running, On Hold, Completed and Cancelled. They are **one table
 * cut six ways**, so one controller serves all of them: every route carries a
 * `stage` default, and `{project}` resolves only inside that stage
 * (`AppServiceProvider::configureRouteBindings()`), so a project moved
 * elsewhere meanwhile is a 404.
 *
 * Laid out as {@see ClientController}: one index page with Active/Deleted tabs,
 * plus a details page per project (owner, 2026-12-23). Every write arrives from
 * a dialog on one of the two and answers `back()` with a toast.
 * A project is created only on Upcoming, and reaches the other lists through
 * the change-stage action.
 *
 * Every query here is the selected company's (ARCHITECTURE.md §9.10): with no
 * company selected the page gets `company: null` and draws a panel instead of
 * the table. No spreadsheet import: projects are entered by hand.
 */
class ProjectController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(
        protected SelectedCompany $selectedCompany,
    ) {}

    public function index(
        ProjectIndexRequest $request,
        ProjectListQuery $list,
        ProjectRepository $projects,
    ): Response {
        $stage = $this->listStage($request);
        $filters = $request->filters();
        $company = $this->selectedCompany->current();

        return Inertia::render('projects/management/projects/index', [
            'projects' => $list->handle($stage, $filters, $request->view() === 'trashed'),
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
            ],
            'stage' => ['value' => $stage->value, 'label' => $stage->label()],
            ...$this->formOptions($company !== null),
            'sortable' => Project::SORTABLE,
            'filterable' => Project::FILTERABLE,
            'perPageOptions' => ProjectIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $projects->tabCounts($stage),
        ]);
    }

    public function show(
        Request $request,
        Project $project,
        ProjectDetailsQuery $details,
        ProjectTeamQuery $team,
        ProjectMemberOptionsQuery $memberOptions,
        TenderDocumentsQuery $tenderDocuments,
        TenderProductsQuery $tenderProducts,
        ProjectTasksQuery $tasks,
        ProductCategoryOptionsQuery $productCategoryOptions,
        UnitOptionsQuery $unitOptions,
        TenderProductGuard $tenderProductGuard,
        ProjectTaskGateGuard $taskGate,
    ): Response|RedirectResponse {
        if ($project->stage !== $this->listStage($request)) {
            // The open tab (`?tab=`) goes with the project to its new stage (owner, 2026-12-24).
            return to_route(
                "projects.management.{$project->stage->value}.show",
                ['project' => $project, ...$request->only('tab')],
            );
        }

        // The team is read-only on a deleted or closed project, so the picker
        // is sent only when someone may add to it (owner, 2026-12-23).
        $mayAddMembers = ! $project->trashed()
            && ! $project->stage->isClosed()
            && (bool) $request->user()?->can('projects.management.members.create');

        // The goods list is read-only on every stage but Upcoming, and written only by the
        // manager or the team; its pickers are sent only when this reader may use them
        // (owner, 2026-12-23).
        $tenderProductsEditable = ! $project->trashed() && $tenderProductGuard->stageBlocker($project) === null;
        $tenderProductsMayWrite = $tenderProductGuard->teamBlocker($project, $request->user()) === null;
        $mayEditTenderProducts = $tenderProductsEditable
            && $tenderProductsMayWrite
            && (bool) ($request->user()?->can('projects.management.tender-products.create') || $request->user()?->can('projects.management.tender-products.update'));
        $products = $tenderProducts->handle($project);

        // What the Change stage dialog greys out, and why (owner, 2026-12-26):
        // unfinished tasks block a forward move. Convenience only — the dialog
        // still posts, and `ChangeProjectStageCommand` still refuses it
        // (ARCHITECTURE.md §8.3).
        $stageBlockers = $project->trashed() ? [] : collect(ProjectStage::cases())
            ->reject(fn (ProjectStage $candidate): bool => $candidate === $project->stage)
            ->mapWithKeys(fn (ProjectStage $candidate): array => [$candidate->value => $taskGate->blocker($project, $candidate)])
            ->filter()
            ->all();

        return Inertia::render('projects/management/projects/show', [
            'project' => $details->handle($project),
            'stage' => ['value' => $project->stage->value, 'label' => $project->stage->label()],
            'members' => $team->handle($project),
            // Read-only on every stage but Upcoming; each row says whether this reader may upload (owner, 2026-12-23).
            'tenderDocuments' => $tenderDocuments->handle($project, $request->user()),
            'tenderDocumentsEditable' => ! $project->trashed() && $project->stage === ProjectStage::Upcoming,
            'tasks' => $tasks->handle($project, $request->user()),
            'tasksDeleted' => $tasks->handle($project, $request->user(), trashed: true),
            'tenderProducts' => $products['lines'],
            'tenderProductsTotal' => $products['total'],
            'tenderProductsEditable' => $tenderProductsEditable,
            'tenderProductsMayWrite' => $tenderProductsMayWrite,
            // Only the categories: the products themselves are fetched per category by the
            // dialog's combobox, so the page no longer carries the catalogue (owner, 2026-12-26).
            'productCategoryOptions' => $mayEditTenderProducts ? $productCategoryOptions->activeOnly() : [],
            'unitOptions' => $mayEditTenderProducts ? $unitOptions->handle($project) : [],
            'memberOptions' => $mayAddMembers ? $memberOptions->handle($project) : [],
            'stageBlockers' => $stageBlockers,
            // A project was found, so a company is selected.
            ...$this->formOptions(true),
        ]);
    }

    public function store(ProjectRequest $request, CreateProjectCommand $create): RedirectResponse
    {
        $companyId = $this->selectedCompany->id();

        if ($companyId === null) {
            return $this->refuse(__('Select a company in the header before adding a project.'));
        }

        return $this->respond($create->handle($companyId, $request->toData()), __('Project created in Upcoming.'));
    }

    public function update(ProjectRequest $request, Project $project, UpdateProjectCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($project, $request->toData()), __('Project updated.'));
    }

    /**
     * Move one project to another stage, and so to another list. Leaving
     * Completed or Cancelled needs the reopen permission on top of this
     * route's own — passed to the command as a flag, which holds the rule.
     */
    public function stage(ProjectStageRequest $request, Project $project, ChangeProjectStageCommand $change): RedirectResponse
    {
        $to = $request->stage();

        return $this->respond(
            $change->handle($project, $to, $this->mayReopen($request)),
            __('Project moved to :stage.', ['stage' => $to->label()]),
        );
    }

    /**
     * Move the ticked projects (Active tab) to one stage.
     */
    public function bulkStage(ProjectBulkStageRequest $request, BulkChangeProjectStageCommand $bulk): RedirectResponse
    {
        $to = $request->stage();

        return $this->respondToBulk(
            $bulk->handle($request->ids(), $to, $this->mayReopen($request)),
            ':count project moved to :stage.|:count projects moved to :stage.',
            'Not moved — :reasons',
            ['stage' => $to->label()],
        );
    }

    public function destroy(Project $project, DeleteProjectCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($project), __('Project moved to Deleted.'));
    }

    public function restore(Project $project, RestoreProjectCommand $restore): RedirectResponse
    {
        return $this->respond($restore->handle($project), __('Project restored.'));
    }

    public function forceDelete(Project $project, ForceDeleteProjectCommand $forceDelete): RedirectResponse
    {
        return $this->respond($forceDelete->handle($project), __('Project permanently deleted.'));
    }

    /**
     * Delete the ticked projects (Active tab). The model's scope confines the
     * query to the selected company, so an id of another company's project is
     * not found and not counted (ARCHITECTURE.md §9.10).
     */
    public function bulkDestroy(BulkRequest $request, BulkDeleteProjectsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count project moved to Deleted.|:count projects moved to Deleted.');
    }

    /**
     * Permanently delete the ticked projects (Deleted tab).
     */
    public function bulkForceDelete(BulkRequest $request, BulkForceDeleteProjectsCommand $bulk): RedirectResponse
    {
        return $this->respondToBulk($bulk->handle($request->ids()), ':count project permanently deleted.|:count projects permanently deleted.');
    }

    /**
     * The stage of the list the request came from: each stage's routes carry it
     * as a route default.
     */
    private function listStage(Request $request): ProjectStage
    {
        return ProjectStage::from((string) $request->route()?->defaults['stage']);
    }

    /**
     * What the project form and the stage dialog offer, on the lists and on the
     * details page alike. Clients and managers are a company's, so there are
     * none without one.
     *
     * @return array<string, mixed>
     */
    private function formOptions(bool $hasCompany): array
    {
        return [
            'stages' => ProjectStage::options(),
            'statuses' => RecordStatus::options(),
            'billingMethods' => ProjectBillingMethod::options(),
            'clients' => $hasCompany ? app(ClientOptionsQuery::class)->handle() : [],
            'managers' => $hasCompany ? app(ManagerOptionsQuery::class)->handle() : [],
            'tenderTypes' => app(TenderTypeOptionsQuery::class)->handle(),
            'currencies' => app(CurrencyOptionsQuery::class)->handle(),
        ];
    }

    private function mayReopen(Request $request): bool
    {
        return (bool) $request->user()?->can('projects.management.projects.reopen');
    }
}
