<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\UpdateImportLimitsCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportLimitUpdateRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Application Settings → Import Limits: the caps every spreadsheet import is
 * read under (ARCHITECTURE.md §9.13). The tab itself is rendered by
 * {@see ApplicationSettingController}; this saves it.
 */
class ImportLimitController extends Controller
{
    use RespondsWithCommandResult;

    public function update(ImportLimitUpdateRequest $request, UpdateImportLimitsCommand $command): RedirectResponse
    {
        /** @var array{max_rows: int, max_columns: int, max_sheets: int} $attributes */
        $attributes = $request->validated();

        return $this->respond($command->handle($attributes), __('Import limits saved.'));
    }
}
