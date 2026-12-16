<?php

declare(strict_types=1);

namespace App\Task\Domain\Exception;

use RuntimeException;

/**
 * Indicates that the task changed since it was read.
 */
final class TaskVersionConflict extends RuntimeException
{
}
