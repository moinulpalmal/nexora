<?php

namespace App\Http\Requests\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use App\Http\Requests\BulkRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Moving the ticked projects to one stage: {@see BulkRequest}'s `ids`, plus the
 * stage they are going to.
 */
class ProjectBulkStageRequest extends BulkRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'stage' => ['required', Rule::enum(ProjectStage::class)],
        ];
    }

    public function stage(): ProjectStage
    {
        return ProjectStage::from($this->string('stage')->value());
    }
}
