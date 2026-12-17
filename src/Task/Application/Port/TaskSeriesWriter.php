<?php

declare(strict_types=1);

namespace App\Task\Application\Port;

use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\TaskSeriesPrefix;
use Closure;

/**
 * Supports changes to task series under the workspace owner's lock.
 */
interface TaskSeriesWriter
{
    /**
     * Runs the operation in a transaction if the caller owns the locked workspace.
     *
     * @param Closure(): T $operation
     *
     * @return T|null
     *
     * @template T
     */
    public function forOwner(int $ownerId, string $workspaceUuid, Closure $operation): mixed;

    /**
     * Checks whether a series already uses the prefix within the locked workspace.
     */
    public function prefixExists(string $workspaceUuid, TaskSeriesPrefix $prefix): bool;

    /**
     * Locks the requested series in the workspace for a write.
     */
    public function lockSeries(string $workspaceUuid, string $seriesUuid): ?TaskSeries;

    /**
     * Schedules the new series for insertion in the current transaction.
     */
    public function add(TaskSeries $series): void;
}
