<?php

declare(strict_types=1);

namespace App\Task\Domain\ValueObject;

use App\Task\Domain\Exception\InvalidTaskField;

use function preg_match;

/**
 * A validated display name for a task series write.
 */
final readonly class TaskSeriesName
{
    public const int MAX_LENGTH = 80;

    /** The trimmed display name stored for the series. */
    public string $value;

    /**
     * Trims the display name and checks its length and characters.
     */
    public function __construct(string $value)
    {
        $name = mb_trim($value, encoding: 'UTF-8');

        if (
            $name === ''
            || mb_strlen($name, 'UTF-8') > self::MAX_LENGTH
            || preg_match('/[\x00-\x1f\x7f]/', $name) === 1
        ) {
            throw new InvalidTaskField(sprintf(
                'Enter a non-empty task series name of at most %d characters.',
                self::MAX_LENGTH,
            ));
        }

        $this->value = $name;
    }
}
