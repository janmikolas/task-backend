<?php

declare(strict_types=1);

namespace App\Task\Domain\Exception;

use RuntimeException;

/**
 * Indicates that the requested series prefix conflicts with a workspace series.
 */
final class TaskSeriesPrefixTaken extends RuntimeException
{
}
