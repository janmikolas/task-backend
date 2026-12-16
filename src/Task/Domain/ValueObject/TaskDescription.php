<?php

declare(strict_types=1);

namespace App\Task\Domain\ValueObject;

use App\Task\Domain\Exception\InvalidTaskField;

/**
 * A validated description for a task write.
 */
final readonly class TaskDescription
{
    public const int MAX_LENGTH = 10000;

    /**
     * Accepts an empty description and preserves formatting in the supplied text.
     */
    public function __construct(public string $value)
    {
        if (str_contains($value, "\0")) {
            throw new InvalidTaskField('The task description must be text.');
        }

        if (mb_strlen($value, 'UTF-8') > self::MAX_LENGTH) {
            throw new InvalidTaskField(sprintf('Use up to %d characters for the task description.', self::MAX_LENGTH));
        }
    }
}
