<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Deactivating a team member (owner, 2026-12-26). `successor_member_id` is
 * posted only when the dialog asked for one — the member carries open tasks
 * or a tender-document responsibility — and is optional otherwise. Whether
 * one is actually *required* is `ProjectTeamGuard::successorBlocker()`'s,
 * because that depends on counts the request cannot see cheaply; this only
 * shapes what was posted.
 */
class ProjectMemberDeactivateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->id : 0;
        $member = $this->route('member');
        $memberId = $member instanceof ProjectMember ? $member->id : 0;

        return [
            'successor_member_id' => [
                'nullable',
                'integer',
                Rule::exists('project_members', 'id')
                    ->where('project_id', $projectId)
                    ->where('status', 'A'),
                Rule::notIn([$memberId]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'successor_member_id.exists' => __('Choose another active member of this project\'s team to take over.'),
            'successor_member_id.not_in' => __('Choose another active member of this project\'s team to take over.'),
        ];
    }

    public function successorId(): ?int
    {
        $id = $this->input('successor_member_id');

        return $id !== null ? (int) $id : null;
    }
}
