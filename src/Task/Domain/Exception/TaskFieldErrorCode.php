<?php

declare(strict_types=1);

namespace App\Task\Domain\Exception;

/** Stable reasons for rejecting the title or description on a task write. */
enum TaskFieldErrorCode: string
{
    case TitleInvalid = 'task_title_invalid';
    case TitleTooLong = 'task_title_too_long';
    case DescriptionInvalid = 'task_description_invalid';
    case DescriptionTooLong = 'task_description_too_long';
}
