<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

/** Requests removal of a task from workspace views. */
final readonly class DeleteTaskCommand
{
    /** Identifies the actor and the task within the workspace. */
    public function __construct(
        public int $userId,
        public string $workspaceUuid,
        public string $taskUuid,
    ) {
    }
}
