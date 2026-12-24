<?php

namespace App\Http\Requests\ProjectManagement;

use App\Commands\ProjectManagement\TenderProductGuard;
use App\Data\ProjectManagement\TenderProductData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Adding or changing a tender product line: a product, a quantity in a unit of
 * measure, an optional estimated unit price, and the specification, delivery
 * timeline and remarks (owner, 2026-12-23).
 *
 * **The project comes from the route, never the body.** The quantity and the
 * price are decimal *strings* and stay so. What depends on the data — the product
 * and the unit being the company's and active, the quantity being above zero
 * with no more decimals than the unit takes — is
 * {@see TenderProductGuard::dataBlocker()}, which holds the sentences because a
 * line may be written without a form; this request only places its answer on the
 * field it is about.
 */
class TenderProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];

        foreach (['quantity', 'unit_price', 'description', 'delivery_timeline', 'remarks'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $value = trim($value);
                $merged[$field] = $value === '' && $field !== 'quantity' ? null : $value;
            }
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'unit_id' => ['required', 'integer'],
            'quantity' => ['required', 'string', 'regex:/^\d+(\.\d{1,4})?$/'],
            'unit_price' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'delivery_timeline' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => __('Choose a product.'),
            'unit_id.required' => __('Choose a unit of measure.'),
            'quantity.required' => __('Enter the quantity.'),
            'quantity.regex' => __('The quantity must be a positive number with at most 4 decimal places.'),
            'unit_price.regex' => __('The estimated unit price must be zero or more, with at most 2 decimal places.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id' => __('product'),
            'unit_id' => __('unit of measure'),
            'unit_price' => __('estimated unit price'),
            'delivery_timeline' => __('delivery timeline'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $project = $this->route('project');

            if ($validator->errors()->isNotEmpty() || ! $project instanceof Project) {
                return;
            }

            $line = $this->route('tenderProduct');
            $sentence = app(TenderProductGuard::class)->dataBlocker($project, $this->dataFrom($validator->valid()), $line instanceof TenderProduct ? $line : null);

            if ($sentence !== null) {
                $validator->errors()->add($this->fieldFor($sentence), $sentence);
            }
        }];
    }

    public function toData(): TenderProductData
    {
        return $this->dataFrom($this->validated());
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function dataFrom(array $validated): TenderProductData
    {
        return new TenderProductData(
            product_id: (int) $validated['product_id'],
            unit_id: (int) $validated['unit_id'],
            quantity: (string) $validated['quantity'],
            unit_price: isset($validated['unit_price']) ? (string) $validated['unit_price'] : null,
            description: $this->blankToNull($validated['description'] ?? null),
            delivery_timeline: $this->blankToNull($validated['delivery_timeline'] ?? null),
            remarks: $this->blankToNull($validated['remarks'] ?? null),
        );
    }

    /**
     * The field a data sentence is about, read from the sentence itself so the
     * guard stays the one place it is worded.
     */
    private function fieldFor(string $sentence): string
    {
        $sentence = mb_strtolower($sentence);

        return match (true) {
            str_contains($sentence, 'quantity') => 'quantity',
            str_contains($sentence, 'price') => 'unit_price',
            str_contains($sentence, 'product') => 'product_id',
            default => 'unit_id',
        };
    }

    private function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
