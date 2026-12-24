<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The projects table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentProjectRepository implements ProjectRepository
{
    public function paginateForList(ProjectStage $stage, array $filters, bool $trashed): LengthAwarePaginator
    {
        return Project::query()
            ->with(['client:id,code,name', 'manager:id,employee_code,name'])
            ->inStage($stage)
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function loadDetails(Project $project): Project
    {
        return $project->load(['client', 'tenderType', 'manager.designation', 'insertedBy', 'lastUpdatedBy']);
    }

    public function tabCounts(ProjectStage $stage): array
    {
        return [
            'active' => Project::query()->inStage($stage)->count(),
            'trashed' => Project::onlyTrashed()->inStage($stage)->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Project::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Project::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return Project::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function countForClient(int $clientId): int
    {
        return Project::withoutGlobalScopes()->where('client_id', $clientId)->count();
    }

    public function countForTenderType(int $tenderTypeId): int
    {
        return Project::withoutGlobalScopes()->where('tender_type_id', $tenderTypeId)->count();
    }

    public function countManagedBy(int $employeeId): int
    {
        return Project::withoutGlobalScopes()->where('manager_employee_id', $employeeId)->count();
    }

    /**
     * The company row is locked for the length of the transaction, so two
     * projects created at once cannot take the same number; the unique index
     * on `code` is the backstop.
     */
    public function create(int $companyId, ProjectData $data): Project
    {
        return DB::transaction(function () use ($companyId, $data): Project {
            $company = Company::withoutGlobalScopes()->lockForUpdate()->findOrFail($companyId);

            $project = new Project($data->attributes());
            $project->company_id = $companyId;
            $project->stage = ProjectStage::initial();
            $project->code = $this->nextCode($company);
            $project->save();

            return $project;
        });
    }

    public function update(Project $project, ProjectData $data): void
    {
        $project->update($data->attributes());
    }

    public function changeStage(Project $project, ProjectStage $stage): void
    {
        $project->stage = $stage;
        $project->save();
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }

    public function restore(Project $project): void
    {
        $project->restore();
    }

    public function forceDelete(Project $project): void
    {
        $project->forceDelete();
    }

    /**
     * `{COMPANY}-PRJ-{YYYY}-{0001}`: the company's short code, the year, and
     * the next sequence of that company and year — deleted projects counted,
     * so a number is never reused. The sequence is read in PHP because it
     * outgrows its four digits only after 9,999 projects in a year, and a
     * string sort would then misplace it.
     */
    private function nextCode(Company $company): string
    {
        $prefix = sprintf('%s-PRJ-%d-', $company->short_code, now()->year);

        $last = Project::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereRaw("code LIKE ? ESCAPE '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $prefix).'%'])
            ->pluck('code')
            ->map(fn (string $code): int => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
