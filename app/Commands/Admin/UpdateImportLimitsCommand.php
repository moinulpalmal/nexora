<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Repositories\Admin\ImportLimitRepository;

/**
 * Save the caps every spreadsheet import is read under (Application Settings →
 * Import Limits, ARCHITECTURE.md §9.13). The first save creates the row.
 *
 * `max_file_size_kb` is not here: PHP's own upload limit bounds it, so it
 * stays in `config/sheet-import.php`.
 */
class UpdateImportLimitsCommand
{
    public function __construct(private readonly ImportLimitRepository $limits) {}

    /**
     * @param  array{max_rows: int, max_columns: int, max_sheets: int}  $attributes
     */
    public function handle(array $attributes): CommandResult
    {
        return CommandResult::ok($this->limits->save($attributes));
    }
}
