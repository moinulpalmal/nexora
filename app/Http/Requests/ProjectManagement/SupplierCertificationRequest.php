<?php

namespace App\Http\Requests\ProjectManagement;

use App\Data\ProjectManagement\SupplierCertificationData;
use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Holding or changing one of a supplier's certifications (owner, 2026-12-26):
 * which catalogue certification, its certificate number, when it was issued
 * and when it expires, and remarks. One request for both verbs, as
 * {@see SupplierRequest}.
 *
 * **The supplier comes from the route, never the body.** A supplier holds
 * each certification at most once — the unique check is scoped to the
 * supplier, not the whole table. The certification must be active to be
 * *chosen*, but a row already holding one later deactivated keeps it on edit
 * — as `SupplierRequest`'s category.
 */
class SupplierCertificationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $trim = fn (string $key): mixed => is_string($value = $this->input($key)) ? trim($value) : $value;

        $this->merge([
            'certificate_no' => $trim('certificate_no'),
            'remarks' => $trim('remarks'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        $certification = $this->route('supplierCertification');
        $exceptId = $certification instanceof SupplierCertification ? $certification->id : null;

        $rules = [
            'certification_id' => [
                'required',
                'integer',
                Rule::exists('certifications', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn (Builder $query) => $query
                        ->where('status', RecordStatus::Active->value)
                        ->orWhere('id', $certification instanceof SupplierCertification ? $certification->certification_id : 0)),
            ],
            'certificate_no' => ['nullable', 'string', 'max:100'],
            'issued_on' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];

        if ($supplier instanceof Supplier) {
            $rules['certification_id'][] = Rule::unique('supplier_certifications', 'certification_id')
                ->where('supplier_id', $supplier->id)
                ->ignore($exceptId);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'certification_id.required' => __('Choose a certification.'),
            'certification_id.exists' => __('Choose an active certification.'),
            'certification_id.unique' => __('This supplier already holds that certification.'),
            'expiry_date.after_or_equal' => __('The expiry date cannot be before the issue date.'),
        ];
    }

    /**
     * The validated input, as the one object every supplier certification
     * write takes (ARCHITECTURE.md §7).
     */
    public function toData(): SupplierCertificationData
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->value() : null;

        return new SupplierCertificationData(
            certification_id: $this->integer('certification_id'),
            certificate_no: $optional('certificate_no'),
            issued_on: $optional('issued_on'),
            expiry_date: $optional('expiry_date'),
            remarks: $optional('remarks'),
        );
    }
}
