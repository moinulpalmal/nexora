<?php

namespace App\Http\Requests\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Moving one project to another stage: the stage it is going to. The route
 * already says which project, and the command holds the rules (the reopen
 * permission, "already in that stage").
 */
class ProjectStageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(ProjectStage::class)],
        ];
    }

    public function stage(): ProjectStage
    {
        return ProjectStage::from($this->string('stage')->value());
    }
}
