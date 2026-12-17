<?php

declare(strict_types=1);

namespace App\Task\Application\Port;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Repository\TaskRepository;
use Closure;

/**
 * Supports task writes under workspace and task-series locks.
 *
 * @phpstan-import-type TaskChange from TaskRepository
 */
interface TaskWriter
{
    /**
     * Runs the operation in a transaction, holding acquired locks until it completes.
     *
     * @param Closure(): T $operation
     *
     * @return T
     *
     * @template T
     */
    public function transactional(Closure $operation): mixed;

    /**
     * Locks write access and the selected or default series within the current transaction.
     */
    public function lockSeriesForWriter(int $userId, string $workspaceUuid, ?string $seriesUuid): ?TaskSeries;

    /**
     * Locks an accessible task for a writer within the current transaction.
     */
    public function lockTaskForWriter(int $userId, string $workspaceUuid, string $taskUuid): ?Task;

    /**
     * Flushes the task and any changed series counter within the current transaction.
     */
    public function save(Task $task): void;

    /**
     * Stores a revision and flushes any task changes within the current transaction.
     *
     * @param list<TaskChange> $changes
     */
    public function recordRevision(Task $task, int $userId, array $changes): void;
}
