<?php

declare(strict_types=1);

namespace App\Task\Domain\ValueObject;

use App\Task\Domain\Exception\InvalidTaskField;
use App\Task\Domain\Exception\TaskFieldErrorCode;

use function str_contains;

/**
 * A validated title for a task write.
 */
final readonly class TaskTitle
{
    public const int MAX_LENGTH = 200;

    /** The trimmed display title stored for the task. */
    public string $value;

    /**
     * Trims the title and checks that it contains between one and 200 characters.
     */
    public function __construct(string $value)
    {
        $title = mb_trim($value, encoding: 'UTF-8');

        if ($title === '' || str_contains($value, "\0")) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::TitleInvalid);
        }

        if (mb_strlen($title, 'UTF-8') > self::MAX_LENGTH) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::TitleTooLong);
        }

        $this->value = $title;
    }
}
