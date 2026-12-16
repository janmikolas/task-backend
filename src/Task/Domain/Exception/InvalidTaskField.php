<?php

declare(strict_types=1);

namespace App\Task\Domain\Exception;

use DomainException;

/**
 * Indicates that a supplied value violates a task or series field rule.
 */
final class InvalidTaskField extends DomainException
{
}
