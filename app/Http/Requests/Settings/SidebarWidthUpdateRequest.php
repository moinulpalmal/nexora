<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The width the user dragged the sidebar to, in pixels.
 *
 * The bounds are the drag handle's own: 192px (12rem) to 384px (24rem). A
 * narrower drag collapses the sidebar to its icon rail instead, which is the
 * `sidebar_state` cookie's business and never reaches this request.
 */
class SidebarWidthUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sidebar_width' => ['required', 'integer', 'between:192,384'],
        ];
    }

    /**
     * The validated width.
     */
    public function width(): int
    {
        return (int) $this->validated('sidebar_width');
    }
}
