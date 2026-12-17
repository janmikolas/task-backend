<?php

declare(strict_types=1);

namespace App\Task\Domain\Exception;

use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use DomainException;

/**
 * Indicates that a supplied value violates a task or series field rule.
 */
final class InvalidTaskField extends DomainException
{
    /** Keeps the public validation code alongside the fallback message, when available. */
    public function __construct(string $message, public readonly ?TaskFieldErrorCode $errorCode = null)
    {
        parent::__construct($message);
    }

    /** Creates a validation error with a stable code and its default message. */
    public static function forCode(TaskFieldErrorCode $errorCode): self
    {
        $message = match ($errorCode) {
            TaskFieldErrorCode::TitleInvalid => 'Enter a non-empty task title.',
            TaskFieldErrorCode::TitleTooLong => sprintf(
                'Use up to %d characters for the task title.',
                TaskTitle::MAX_LENGTH,
            ),
            TaskFieldErrorCode::DescriptionInvalid => 'Enter a valid task description.',
            TaskFieldErrorCode::DescriptionTooLong => sprintf(
                'Use up to %d characters for the task description.',
                TaskDescription::MAX_LENGTH,
            ),
        };

        return new self($message, $errorCode);
    }
}
