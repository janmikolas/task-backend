<?php

declare(strict_types=1);

namespace App\Task\Domain\Repository;

use App\Task\Domain\Entity\Task;

/**
 * Reads tasks in the context of workspace membership.
 */
interface TaskRepository
{
    /**
     * Lists tasks from all accessible workspace series or the selected series.
     *
     * @return list<Task>|null
     */
    public function listForMember(
        int $userId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $seriesUuid = null,
    ): ?array;

    /**
     * Finds a task in the caller's workspace.
     */
    public function findForMember(int $userId, string $workspaceUuid, string $taskUuid): ?Task;
}
