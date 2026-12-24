<?php

namespace App\Services\ProjectManagement;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Where a tender document's files live (owner, 2026-12-23). Infrastructure, not
 * a use case: it is the private `local` disk, not a table, so it is a service
 * and not a repository (ARCHITECTURE.md §7).
 *
 * The disk is private on purpose — tender papers are confidential — so a file is
 * reached only through the controller's gated `view` and `download` routes, never
 * a URL. Each file is stored under a random name; the name the uploader gave it
 * is kept in the row.
 */
class TenderDocumentStorage
{
    public const string DISK = 'local';

    public const string DIRECTORY = 'tender-documents';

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
     * Store an uploaded file under a random name.
     *
     * The extension and the mime come from what the file *is* (the content), not
     * from what its name claims: a DOCX is a zip, so the guessed extension may be
     * `zip` and the name's own is then trusted — the request has already refused
     * anything that is not one of the allowed types.
     *
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    public function store(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->extension());

        if (! isset(self::MIME_BY_EXTENSION[$extension])) {
            $extension = strtolower($file->getClientOriginalExtension());
        }

        $path = $file->storeAs(self::DIRECTORY, Str::uuid()->toString().'.'.$extension, self::DISK);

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
