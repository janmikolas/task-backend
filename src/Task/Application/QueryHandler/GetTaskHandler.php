<?php

declare(strict_types=1);

namespace App\Task\Application\QueryHandler;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Repository\TaskRepository;

/** Retrieves an individual task for a workspace member. */
final readonly class GetTaskHandler
{
    /** Receives the workspace-scoped task reader. */
    public function __construct(private TaskRepository $tasks)
    {
    }

    /** Returns the requested task when the member can read it. */
    public function __invoke(int $userId, string $workspaceUuid, string $taskUuid): ?Task
    {
        return $this->tasks->findForMember($userId, $workspaceUuid, $taskUuid);
    }
}
