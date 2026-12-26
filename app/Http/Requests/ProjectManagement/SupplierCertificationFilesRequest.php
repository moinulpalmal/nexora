<?php

namespace App\Http\Requests\ProjectManagement;

use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Uploading scanned files to one of a supplier's certifications (owner,
 * 2026-12-26): one or several images, PDFs or DOCX files, each up to 20 MB,
 * as {@see TenderDocumentFilesRequest}. The type is judged by what the file
 * *is*, not its name — `mimes` guesses the extension from the content. Who
 * may upload is the command's guard, not the form's.
 */
class SupplierCertificationFilesRequest extends FormRequest
{
    /** Files one upload may carry. */
    public const int MAX_FILES = 10;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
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
            'files.required' => __('Choose at least one file to upload.'),
            'files.min' => __('Choose at least one file to upload.'),
            'files.max' => __('At most :max files can be uploaded at once.', ['max' => self::MAX_FILES]),
            'files.*.mimes' => __('Only images (JPG, PNG, WebP), PDF and DOCX files can be uploaded.'),
            'files.*.max' => __('Each file can be at most 20 MB.'),
            'files.*.file' => __('The file could not be uploaded.'),
            'files.*.uploaded' => __('The file could not be uploaded. It may be larger than the server allows.'),
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploads(): array
    {
        return array_values(array_filter(
            (array) $this->file('files'),
            fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }
}
