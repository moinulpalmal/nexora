<?php

declare(strict_types=1);

namespace App\Services\ProjectManagement;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Where a project's attached files live (owner, 2026-12-23; renamed from
 * `TenderDocumentStorage` on 2026-12-26 when task attachments needed the same
 * private disk, allowed types, cap and gated responses). Infrastructure, not a
 * table, so it is a service and not a repository (ARCHITECTURE.md §7).
 *
 * The disk is private on purpose — tender papers are confidential, and task
 * attachments are kept off a public URL too — so a file is reached only
 * through a controller's gated `view` and `download` routes, never a URL.
 * Each owner (tender documents, task comments) gets its own directory; each
 * file is stored under a random name, with the name the uploader gave it kept
 * in its row.
 */
class ProjectFileStorage
{
    public const string DISK = 'local';

    /** Where a tender document's files are stored. */
    public const string TENDER_DOCUMENTS_DIRECTORY = 'tender-documents';

    /** Where a task thread entry's files are stored (owner, 2026-12-26). */
    public const string TASK_COMMENTS_DIRECTORY = 'project-tasks';

    /** Where a supplier's certificate scans are stored (owner, 2026-12-26). */
    public const string SUPPLIER_CERTIFICATIONS_DIRECTORY = 'supplier-certifications';

    /** The types a file may be, and the one mime each is served as. */
    public const array MIME_BY_EXTENSION = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** Largest file, in kilobytes (owner, 2026-12-23). */
    public const int MAX_KILOBYTES = 20480;

    /**
     * Store an uploaded file under a random name, in the given directory — one
     * of this class's `*_DIRECTORY` constants.
     *
     * The extension and the mime come from what the file *is* (the content), not
     * from what its name claims: a DOCX is a zip, so the guessed extension may be
     * `zip` and the name's own is then trusted — the request has already refused
     * anything that is not one of the allowed types.
     *
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $extension = strtolower((string) $file->extension());

        if (! isset(self::MIME_BY_EXTENSION[$extension])) {
            $extension = strtolower($file->getClientOriginalExtension());
        }

        $path = $file->storeAs($directory, Str::uuid()->toString().'.'.$extension, self::DISK);

        return [
            'path' => (string) $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => self::MIME_BY_EXTENSION[$extension] ?? 'application/octet-stream',
            'size' => (int) $file->getSize(),
        ];
    }

    /**
     * Delete stored files; one that is already gone is not an error.
     *
     * @param  list<string>  $paths
     */
    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    /**
     * The file shown inline (an image or a PDF) or sent as a download. A
     * restrictive CSP and `nosniff` keep an inline file from running anything.
     */
    public function response(string $path, string $name, string $mime, bool $inline): StreamedResponse
    {
        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        if ($inline) {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox";
        }

        $disk = Storage::disk(self::DISK);

        return $inline
            ? $disk->response($path, $name, $headers, 'inline')
            : $disk->download($path, $name, $headers);
    }
}
