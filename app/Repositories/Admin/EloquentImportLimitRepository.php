<?php

namespace App\Repositories\Admin;

use App\Models\ImportLimit;

/**
 * The `import_limits` row over Eloquent; the first save creates it.
 */
class EloquentImportLimitRepository implements ImportLimitRepository
{
    public function save(array $attributes): ImportLimit
    {
        $limits = ImportLimit::query()->firstOrNew(['id' => ImportLimit::SINGLETON_ID]);

        $limits->fill($attributes)->save();

        return $limits;
    }
}
