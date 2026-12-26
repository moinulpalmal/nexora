<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderDocumentData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use Illuminate\Support\Collection;

/**
 * Every tender_documents table read and write (ARCHITECTURE.md §7).
 *
 * Reads are the selected company's through the model's `company` scope, except
 * the two that answer a guard or the scheduled reminder, which have no selected
 * company ({@see self::countForMember()}, {@see self::awaitingFiles()}).
 */
interface TenderDocumentRepository
{
    /**
     * A project's documents, by deadline then name, each with its responsible
     * member (and their employee) and its files (and who uploaded them).
     *
     * @return Collection<int, TenderDocument>
     */
    public function forProject(Project $project): Collection;

    /**
     * Whether the project already has a document of this name, case-ignored —
     * `$exceptId` leaves one out, for an edit.
     */
    public function nameTaken(Project $project, string $name, ?int $exceptId = null): bool;

    public function create(Project $project, TenderDocumentData $data): TenderDocument;

    public function update(TenderDocument $document, TenderDocumentData $data): void;

    public function delete(TenderDocument $document): void;

    /**
     * How many documents name the member as responsible, for
     * `DeactivateProjectMemberCommand` (§9.14) — every scope removed.
     */
    public function countForMember(int $memberId): int;

    /**
     * Move every document responsible for `$fromMemberId` to `$toMemberId`
     * (owner, 2026-12-26), part of deactivating a member whose tasks and
     * tender-document responsibilities transfer in the same act.
     *
     * @return Collection<int, TenderDocument> the documents moved
     */
    public function reassignResponsibility(int $fromMemberId, int $toMemberId): Collection;

    /**
     * The documents a reminder is due for: no file yet, on a project that is
     * still Upcoming and not deleted, with a deadline on or before `$until`.
     * Every company, because the scheduler has no selected one.
     *
     * @return Collection<int, TenderDocument> with the project (and its
     *                                         manager's account) and the responsible member (and their account)
     */
    public function awaitingFiles(string $until): Collection;
}
