<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Exception\TaskVersionRequired;
use App\Task\Application\Port\TaskWriter;
use App\Task\Domain\Entity\Task;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;

/**
 * Applies versioned task edits and records effective changes.
 */
final readonly class UpdateTaskHandler
{
    /** Receives the port used to lock tasks and persist revisions. */
    public function __construct(private TaskWriter $tasks)
    {
    }

    /**
     * Applies changes and saves their revision while holding the task lock.
     *
     * @param array{title?: TaskTitle, description?: TaskDescription, done?: bool} $changes
     */
    public function __invoke(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        array $changes,
        ?int $expectedVersion = null,
    ): ?Task {
        return $this->tasks->transactional(
            function () use ($userId, $workspaceUuid, $taskUuid, $changes, $expectedVersion): ?Task {
                $task = $this->tasks->lockTaskForWriter($userId, $workspaceUuid, $taskUuid);

                if ($task === null) {
                    return null;
                }

                if ($expectedVersion === null && (isset($changes['title']) || isset($changes['description']))) {
                    throw new TaskVersionRequired();
                }

                $revision = $task->update($changes, $expectedVersion);

                if ($revision !== []) {
                    $this->tasks->recordRevision($task, $userId, $revision);
                }

                return $task;
            },
        );
    }
}
