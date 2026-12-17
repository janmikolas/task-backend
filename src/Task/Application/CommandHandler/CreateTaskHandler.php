<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Port\TaskWriter;
use App\Task\Domain\Entity\Task;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;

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
    public function __invoke(
        int $userId,
        string $workspaceUuid,
        TaskTitle $title,
        TaskDescription $description,
        ?string $seriesUuid = null,
    ): ?Task {
        return $this->tasks->transactional(
            function () use ($userId, $workspaceUuid, $title, $description, $seriesUuid): ?Task {
                $series = $this->tasks->lockSeriesForWriter($userId, $workspaceUuid, $seriesUuid);

                if ($series === null) {
                    return null;
                }

                $task = Task::create($series, $title, $description);
                $this->tasks->save($task);
                $this->tasks->recordRevision($task, $userId, []);

                return $task;
            },
        );
    }
}
