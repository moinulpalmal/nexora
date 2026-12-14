<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Where a user's avatar file lives (ARCHITECTURE.md §9.6). Infrastructure, not
 * a use case: it is the `public` disk, not a table, so it is a service and not
 * a repository (§7).
 *
 * Writes to the user row are **quiet**: the file is not an account detail
 * anyone needs diffed, and the column change would otherwise be its own
 * `updated` audit row.
 *
 * Raster only (owner, 2026-10-28): an SVG served from this disk and opened
 * directly would run its scripts on our domain. The request rules enforce that.
 */
class AvatarStorage
{
    public const string DISK = 'public';

    public const string DIRECTORY = 'avatars';

    /**
     * Store a new avatar under a random name and delete the one it replaces.
     */
    public function replace(User $user, UploadedFile $file): void
    {
        $previous = $user->avatar_path;

        $path = $file->storeAs(
            self::DIRECTORY,
            Str::uuid()->toString().'.'.$file->extension(),
            self::DISK,
        );

        $user->forceFill(['avatar_path' => $path ?: null])->saveQuietly();

        if ($previous !== null) {
            Storage::disk(self::DISK)->delete($previous);
        }
    }

    public function remove(User $user): void
    {
        if ($user->avatar_path === null) {
            return;
        }

        Storage::disk(self::DISK)->delete($user->avatar_path);

        $user->forceFill(['avatar_path' => null])->saveQuietly();
    }

    /**
     * Delete the file of a user who is being deleted for good; the row is
     * already gone, so the path is passed rather than the user.
     */
    public function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
