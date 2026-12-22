<?php

namespace App\Http\Requests\ProjectManagement;

use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Queries\ProjectManagement\CurrencyOptionsQuery;
use App\Services\Admin\SelectedCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating or editing a project. One request for both verbs, as
 * {@see ClientRequest}.
 *
 * **There is no `company_id`, `code` or `stage` field**: the project belongs to
 * the actor's selected company (ARCHITECTURE.md §9.10), its code is generated
 * and its stage starts in Upcoming and moves only through the change-stage
 * action. A browser-sent value for any of them is ignored, not validated.
 *
 * **The client and the manager must be the selected company's** — `Rule::exists`
 * builds a raw query that ignores the model's scope, so the company is named
 * here. Each must be active to be *chosen*, but a project already pointing at
 * one that was later deactivated keeps it on edit, as a product's category.
 * The tender type is group-wide, so it needs no company.
 *
 * The currency is one of the active countries' currency codes (there is no
 * currency master), or the one the project already has.
 */
class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($name = $this->input('name')) ? trim((string) preg_replace('/\s+/', ' ', $name)) : $name,
            'currency' => is_string($currency = $this->input('currency')) ? mb_strtoupper(trim($currency)) : $currency,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $current = $project instanceof Project ? $project : null;
        $companyId = app(SelectedCompany::class)->id() ?? 0;

        // Active, or already the project's own choice.
        $activeOrCurrent = fn (?int $currentId) => fn (Builder $query) => $query
            ->where('status', RecordStatus::Active->value)
            ->orWhere('id', $currentId ?? 0);

        return [
            'name' => ['required', 'string', 'max:150'],
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at')
                    ->where($activeOrCurrent($current?->client_id)),
            ],
            'tender_type_id' => [
                'nullable',
                'integer',
                Rule::exists('tender_types', 'id')
                    ->whereNull('deleted_at')
                    ->where($activeOrCurrent($current?->tender_type_id)),
            ],
            'manager_employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at')
                    ->where($activeOrCurrent($current?->manager_employee_id)),
            ],
            'billing_method' => ['required', Rule::enum(ProjectBillingMethod::class)],
            'currency' => [
                'required',
                'string',
                'size:3',
                Rule::in([...app(CurrencyOptionsQuery::class)->codes(), ...($current === null ? [] : [$current->currency])]),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(RecordStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.exists' => __('Choose an active client of this company.'),
            'tender_type_id.exists' => __('Choose an active tender type.'),
            'manager_employee_id.exists' => __('Choose an active employee of this company.'),
            'currency.in' => __('Choose one of the listed currencies.'),
            'end_date.after_or_equal' => __('The end date cannot be before the start date.'),
            'budget.decimal' => __('The budget takes at most two decimal places.'),
        ];
    }

    /**
     * "The client field is required.", not "client id".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => __('client'),
            'tender_type_id' => __('tender type'),
            'manager_employee_id' => __('project manager'),
            'billing_method' => __('billing method'),
            'start_date' => __('start date'),
            'end_date' => __('end date'),
        ];
    }

    /**
     * The validated input, as the one object every project write takes
     * (ARCHITECTURE.md §7). The console, a job or a later API builds the same
     * object without a request.
     */
    public function toData(): ProjectData
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->value() : null;

        return new ProjectData(
            name: $this->string('name')->value(),
            client_id: $this->integer('client_id'),
            manager_employee_id: $this->integer('manager_employee_id'),
            billing_method: ProjectBillingMethod::from($this->string('billing_method')->value()),
            currency: $this->string('currency')->value(),
            tender_type_id: $this->filled('tender_type_id') ? $this->integer('tender_type_id') : null,
            start_date: $optional('start_date'),
            end_date: $optional('end_date'),
            budget: $optional('budget'),
            description: $optional('description'),
            status: RecordStatus::from($this->string('status')->value()),
        );
    }
}
