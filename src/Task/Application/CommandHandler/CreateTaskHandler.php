<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Command\CreateTaskCommand;
use App\Task\Application\Port\TaskWriter;
use App\Task\Domain\Entity\Task;

/**
 * Creates a task and records its initial revision.
 */
final readonly class CreateTaskHandler
{
    /** Receives the port that holds the series lock during task creation. */
    public function __construct(private TaskWriter $tasks)
    {
    }

    /** Allocates the task number and saves the task and initial revision together. */
    public function __invoke(CreateTaskCommand $command): ?Task
    {
        return $this->tasks->transactional(function () use ($command): ?Task {
            $series = $this->tasks->lockSeriesForWriter(
                $command->userId,
                $command->workspaceUuid,
                $command->seriesUuid,
            );

            if ($series === null) {
                return null;
            }

            $task = Task::create($series, $command->title, $command->description);
            $this->tasks->save($task);
            $this->tasks->recordRevision($task, $command->userId, []);

            return $task;
        });
    }
}
