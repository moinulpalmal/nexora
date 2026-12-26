<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use Illuminate\Support\Collection;

/**
 * The tender_documents table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3). The rows are not audited themselves —
 * the command records the change on the project.
 */
class EloquentTenderDocumentRepository implements TenderDocumentRepository
{
    public function forProject(Project $project): Collection
    {
        return TenderDocument::query()
            ->where('project_id', $project->id)
            ->with(['member.employee', 'files.insertedBy:id,name'])
            ->orderBy('upload_deadline')
            ->orderBy('name')
            ->get();
    }

    public function nameTaken(Project $project, string $name, ?int $exceptId = null): bool
    {
        return TenderDocument::query()
            ->where('project_id', $project->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function create(Project $project, TenderDocumentData $data): TenderDocument
    {
        $document = new TenderDocument($this->attributes($data));
        $document->project_id = $project->id;
        $document->company_id = $project->company_id;
        $document->save();

        return $document;
    }

    public function update(TenderDocument $document, TenderDocumentData $data): void
    {
        $document->update($this->attributes($data));
    }

    public function delete(TenderDocument $document): void
    {
        $document->delete();
    }

    public function countForMember(int $memberId): int
    {
        return TenderDocument::withoutGlobalScopes()->where('project_member_id', $memberId)->count();
    }

    public function reassignResponsibility(int $fromMemberId, int $toMemberId): Collection
    {
        return TenderDocument::withoutGlobalScopes()
            ->where('project_member_id', $fromMemberId)
            ->get()
            ->each(fn (TenderDocument $document) => $document->update(['project_member_id' => $toMemberId]));
    }

    public function awaitingFiles(string $until): Collection
    {
        return TenderDocument::withoutGlobalScopes()
            ->whereDoesntHave('files', fn ($query) => $query->withoutGlobalScopes())
            ->whereDate('upload_deadline', '<=', $until)
            ->whereHas('project', fn ($query) => $query
                ->withoutGlobalScopes()
                ->where('stage', ProjectStage::Upcoming->value)
                ->whereNull('deleted_at'))
            ->with([
                'project' => fn ($query) => $query->withoutGlobalScopes(),
                'project.manager.user',
                'member' => fn ($query) => $query->withoutGlobalScopes(),
                'member.employee.user',
            ])
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TenderDocumentData $data): array
    {
        return [
            'name' => $data->name,
            'description' => $data->description,
            'remarks' => $data->remarks,
            'upload_deadline' => $data->upload_deadline,
            'project_member_id' => $data->project_member_id,
        ];
    }
}
