<?php

declare(strict_types=1);

namespace App\Task\Application\Exception;

use RuntimeException;

/**
 * Indicates that a task text update did not include the expected version.
 */
final class TaskVersionRequired extends RuntimeException
{
}
