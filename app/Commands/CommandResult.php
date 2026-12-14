<?php

namespace App\Commands;

use App\Concerns\RespondsWithCommandResult;
use Illuminate\Database\Eloquent\Model;

/**
 * What a command did, in the one shape every caller maps the same way
 * (ARCHITECTURE.md §7, §8.8).
 *
 * A command owns its guards, so a refusal is a *result*, never an exception:
 * {@see self::refused()} carries the sentence naming what still blocks the
 * write and the severity it deserves — `warning` when the actor can clear the
 * cause, `error` when no work lifts the rule. An HTTP caller turns that into a
 * toast with {@see RespondsWithCommandResult}; a console or API
 * caller reads the same fields.
 *
 * Success copy is the caller's ("Department created."), because it is wording
 * for a screen; refusal copy is the command's, because it is the reason.
 */
final readonly class CommandResult
{
    public const string SUCCESS = 'success';

    public const string WARNING = 'warning';

    public const string ERROR = 'error';

    /**
     * @param  list<string>  $refused  one sentence per row a bulk command would not write
     */
    private function __construct(
        public bool $ok,
        public ?string $message,
        public string $type,
        public ?Model $model,
        public int $done,
        public array $refused,
    ) {}

    /**
     * The write happened. The model is returned when the caller needs the new
     * or changed row; the message is left to the caller.
     */
    public static function ok(?Model $model = null, ?string $message = null): self
    {
        return new self(true, $message, self::SUCCESS, $model, 1, []);
    }

    /**
     * A guard refused the write and nothing was written.
     *
     * @param  self::WARNING|self::ERROR  $type
     */
    public static function refused(string $message, string $type = self::WARNING): self
    {
        return new self(false, $message, $type, null, 0, []);
    }

    /**
     * A bulk command's tally: the rows written, and a sentence for each row a
     * guard kept (§8.6). Every row going through is a plain success; one kept
     * back makes the whole result a `warning`, because the actor can clear it.
     *
     * @param  list<string>  $refused
     */
    public static function bulk(int $done, array $refused): self
    {
        return new self(
            $refused === [],
            null,
            $refused === [] ? self::SUCCESS : self::WARNING,
            null,
            $done,
            $refused,
        );
    }
}
