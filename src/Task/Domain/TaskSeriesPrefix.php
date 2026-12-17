<?php

declare(strict_types=1);

namespace App\Task\Domain;

use App\Task\Domain\Exception\InvalidTaskField;

use function preg_match;
use function trim;

/**
 * Represents the prefix selected when adding a task series.
 */
final readonly class TaskSeriesPrefix
{
    public const int MAX_CODE_LENGTH = 16;

    /** The normalized prefix used in a task key. */
    private string $value;

    /**
     * Validates the input code and adds the separator used in task keys.
     */
    public function __construct(string $code)
    {
        $code = mb_trim($code, encoding: 'UTF-8');

        if (strlen($code) > self::MAX_CODE_LENGTH || preg_match('/\A[A-Za-z][A-Za-z0-9_-]*\z/', $code) !== 1) {
            throw new InvalidTaskField(sprintf(
                'Use a prefix such as OPS- with up to %d characters.',
                self::MAX_CODE_LENGTH,
            ));
        }

        $this->value = str_ends_with($code, '-') ? $code : $code . '-';
    }

    /**
     * Returns the prefix including the separator for the task number.
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Keeps the series code and removes trailing hyphens used in task keys.
     */
    public static function defaultName(string $prefix): string
    {
        $name = trim(rtrim(trim($prefix), '-'));

        return $name === '' ? $prefix : $name;
    }
}
