<?php

namespace App\Repositories\Admin;

use App\Models\ImportLimit;
use App\Services\Imports\ImportRunner;

/**
 * The one-row `import_limits` table (ARCHITECTURE.md §9.13). Write only: the
 * engine reads `ImportLimit::current()` directly ({@see ImportRunner::stage()}),
 * because injecting an Admin class into the module-less engine is the coupling
 * §4 exists to prevent.
 */
interface ImportLimitRepository
{
    /**
     * @param  array{max_rows: int, max_columns: int, max_sheets: int}  $attributes
     */
    public function save(array $attributes): ImportLimit;
}
