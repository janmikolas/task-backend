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
    private const array DEFAULT_MESSAGES = [
        TaskFieldErrorCode::TitleInvalid->value => 'Enter a non-empty task title.',
        TaskFieldErrorCode::TitleTooLong->value => 'Use up to ' . TaskTitle::MAX_LENGTH . ' characters for the task title.',
        TaskFieldErrorCode::DescriptionInvalid->value => 'Enter a valid task description.',
        TaskFieldErrorCode::DescriptionTooLong->value => 'Use up to ' . TaskDescription::MAX_LENGTH
            . ' characters for the task description.',
    ];

    /** Keeps the public validation code alongside the fallback message, when available. */
    public function __construct(string $message, public readonly ?TaskFieldErrorCode $errorCode = null)
    {
        parent::__construct($message);
    }

    /** Creates a validation error with a stable code and its default message. */
    public static function forCode(TaskFieldErrorCode $errorCode): self
    {
        return new self(self::DEFAULT_MESSAGES[$errorCode->value], $errorCode);
    }
}
