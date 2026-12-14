<?php

namespace App\Concerns;

use App\Commands\CommandResult;
use Illuminate\Database\Eloquent\Model;

/**
 * How every bulk command writes: **one row at a time, through the single-row
 * command** (ARCHITECTURE.md §8.6).
 *
 * That is the whole point of the loop — each row gets its own audit row and is
 * put to its own guard, so a bulk delete can never write something the single
 * delete would refuse. A row a guard keeps is reported by name and the rest
 * still go.
 */
trait WritesRowByRow
{
    /**
     * @template TModel of Model
     *
     * @param  iterable<TModel>  $rows
     * @param  callable(TModel): CommandResult  $write  the single-row command
     * @param  callable(TModel): string  $label  how a refused row is named in the toast
     */
    protected function eachRow(iterable $rows, callable $write, callable $label): CommandResult
    {
        $done = 0;
        $refused = [];

        foreach ($rows as $row) {
            $result = $write($row);

            if ($result->ok) {
                $done++;

                continue;
            }

            $refused[] = $label($row).': '.$result->message;
        }

        return CommandResult::bulk($done, $refused);
    }
}
