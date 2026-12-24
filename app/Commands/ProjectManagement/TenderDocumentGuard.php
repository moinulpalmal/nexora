<?php

namespace App\Commands\ProjectManagement;

use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;

/**
 * The rules a project's tender documents are held to (owner, 2026-12-23),
 * written once so the commands and the form request cannot word them
 * differently. Each is a guard and not a gate, so it binds a super admin too
 * (ARCHITECTURE.md §9.1) and answers with the sentence that names what blocks
 * the write, or `null` when it may go ahead.
 */
class TenderDocumentGuard
{
    public function __construct(
        private readonly TenderDocumentRepository $documents,
        private readonly ProjectMemberRepository $members,
    ) {}

    /**
     * Tender documents are written only while the project is Upcoming; on every
     * other stage they are read-only.
     */
    public function stageBlocker(Project $project): ?string
    {
        if ($project->stage !== ProjectStage::Upcoming) {
            return __('Tender documents can be changed only while the project is Upcoming.');
        }

        return null;
    }

    /**
     * What a form request also checks, held here because a document may be
     * written without a form: the name is free on the project, the responsible
     * member is on its team, and the deadline is not after the tender's
     * submission date when one is set.
     */
    public function dataBlocker(Project $project, TenderDocumentData $data, ?int $exceptId = null): ?string
    {
        if ($this->documents->nameTaken($project, $data->name, $exceptId)) {
            return __('This project already has a tender document with that name.');
        }

        if ($data->project_member_id !== null && ! $this->members->forProject($project)->contains('id', $data->project_member_id)) {
            return __('Choose a member of this project\'s team.');
        }

        $submission = $project->tender_submission_at;

        if ($submission !== null && $data->upload_deadline > $submission->format('Y-m-d')) {
            return __('The upload deadline cannot be after the tender submission date (:date).', ['date' => $submission->format('Y-m-d')]);
        }

        return null;
    }
}
