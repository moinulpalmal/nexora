<?php

namespace App\Http\Requests\ProjectManagement;

use App\Models\ProjectManagement\ProductCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The tender product dialog's product lookup: a category and what the user has
 * typed (owner, 2026-12-26).
 *
 * Authorization is the route's `permission:` middleware (ARCHITECTURE.md §9.1).
 * The category is looked up **through the model**, not with an `exists` rule:
 * `exists` goes to the query builder and would skip the `company` global scope,
 * so another company's category id would be accepted and its products listed
 * (§9.10).
 */
class ProductOptionsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => [
                'required',
                'integer',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! ProductCategory::query()->whereKey($value)->exists()) {
                        $fail('The selected category is invalid.');
                    }
                },
            ],
            'q' => ['nullable', 'string', 'max:255'],
        ];
    }
}
