<?php

namespace App\Http\Requests\ProjectManagement;

use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\RecordStatus;
use App\Http\Requests\ListRequest;
use App\Models\ProjectManagement\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * One stage's projects list: column filters plus the active/deleted tab
 * (`view`), as `ClientIndexRequest`. The stage is the route, not a filter, and
 * the selected company is not a filter either — the model's scope already
 * confines the list to it.
 */
class ProjectIndexRequest extends ListRequest
{
    protected function sortable(): array
    {
        return Project::SORTABLE;
    }

    protected function filterable(): array
    {
        return Project::FILTERABLE;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function filterRules(): array
    {
        return [
            'view' => ['sometimes', 'in:active,trashed'],
            'filter.status' => ['nullable', Rule::enum(RecordStatus::class)],
            'filter.billing_method' => ['nullable', Rule::enum(ProjectBillingMethod::class)],
            'filter.client_id' => ['nullable', 'integer'],
            'filter.manager_employee_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function filterValues(): array
    {
        return [
            'view' => $this->view(),
        ];
    }

    /**
     * Which tab is open: the live projects, or the soft-deleted ones.
     */
    public function view(): string
    {
        return $this->string('view')->value() === 'trashed' ? 'trashed' : 'active';
    }
}
