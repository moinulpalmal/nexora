<?php

declare(strict_types=1);

namespace App\Http\Requests\ProjectManagement;

use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Adding an ordinary comment to a task's thread, with optional files (owner,
 * 2026-12-26). Who may comment is the command's guard, not the form's.
 */
class ProjectTaskCommentRequest extends FormRequest
{
    /** Files one comment may carry. */
    public const int MAX_FILES = 5;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'files.*' => [
                'file',
                'mimes:'.implode(',', array_keys(ProjectFileStorage::MIME_BY_EXTENSION)),
                'max:'.ProjectFileStorage::MAX_KILOBYTES,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.max' => __('At most :max files can be uploaded at once.', ['max' => self::MAX_FILES]),
            'files.*.mimes' => __('Only images (JPG, PNG, WebP), PDF and DOCX files can be uploaded.'),
            'files.*.max' => __('Each file can be at most 20 MB.'),
            'files.*.file' => __('The file could not be uploaded.'),
        ];
    }

    public function body(): ?string
    {
        $body = $this->validated('body');

        return is_string($body) && trim($body) !== '' ? trim($body) : null;
    }

    /**
     * @return list<UploadedFile>
     */
    public function files(): array
    {
        return array_values(array_filter(
            (array) $this->file('files'),
            fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }
}
