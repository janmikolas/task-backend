<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Command\UpdateTaskCommand;
use App\Task\Application\Exception\TaskVersionRequired;
use App\Task\Application\Port\TaskWriter;
use App\Task\Domain\Entity\Task;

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
     */
    public function __invoke(UpdateTaskCommand $command): ?Task
    {
        return $this->tasks->transactional(function () use ($command): ?Task {
            $task = $this->tasks->lockTaskForWriter($command->userId, $command->workspaceUuid, $command->taskUuid);

            if ($task === null) {
                return null;
            }

            if ($command->expectedVersion === null && ($command->title !== null || $command->description !== null)) {
                throw new TaskVersionRequired();
            }

            $revision = $task->update($command->changes(), $command->expectedVersion);

            if ($revision !== []) {
                $this->tasks->recordRevision($task, $command->userId, $revision);
            }

            return $task;
        });
    }
}
