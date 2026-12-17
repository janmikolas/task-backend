<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Port\TaskWriter;
use DateTimeImmutable;

/**
 * Removes a task from workspace views while preserving its assigned number and history.
 */
final readonly class DeleteTaskHandler
{
    /** Receives the port used to lock and save deleted tasks. */
    public function __construct(private TaskWriter $tasks)
    {
    }

    /** Marks an accessible task as deleted while holding its lock. */
    public function __invoke(int $userId, string $workspaceUuid, string $taskUuid): bool
    {
        return $this->tasks->transactional(
            function () use ($userId, $workspaceUuid, $taskUuid): bool {
                $task = $this->tasks->lockTaskForWriter($userId, $workspaceUuid, $taskUuid);

                if ($task === null) {
                    return false;
                }

                $task->markDeleted(new DateTimeImmutable());
                $this->tasks->save($task);

                return true;
            },
        );
    }
}
