<?php

declare(strict_types=1);

namespace App\Task\Domain\ValueObject;

use App\Task\Domain\Exception\InvalidTaskField;
use App\Task\Domain\Exception\TaskFieldErrorCode;

use function str_contains;

/**
 * A validated description for a task write.
 */
final readonly class TaskDescription
{
    public const int MAX_LENGTH = 10000;

    // Whitespace and line terminators removed by JavaScript's String.prototype.trim().
    private const string TRIM_CHARACTERS = "\t\n\v\f\r \u{00A0}\u{1680}"
        . "\u{2000}\u{2001}\u{2002}\u{2003}\u{2004}\u{2005}\u{2006}\u{2007}\u{2008}\u{2009}\u{200A}"
        . "\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}\u{FEFF}";

    /** The trimmed description stored for the task. */
    public string $value;

    /**
     * Trims the description and preserves whitespace within the text.
     */
    public function __construct(string $value)
    {
        if (str_contains($value, "\0")) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::DescriptionInvalid);
        }

        $description = mb_trim($value, self::TRIM_CHARACTERS, 'UTF-8');

        if (mb_strlen($description, 'UTF-8') > self::MAX_LENGTH) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::DescriptionTooLong);
        }

        $this->value = $description;
    }
}
