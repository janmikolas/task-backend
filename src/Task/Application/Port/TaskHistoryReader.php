<?php

declare(strict_types=1);

namespace App\Task\Application\Port;

use App\Task\Application\Dto\TaskHistoryItem;

/** Reads the saved history of a workspace task. */
interface TaskHistoryReader
{
    /**
     * Lists revisions, most recent first, or returns null if the task is inaccessible.
     *
     * @return list<TaskHistoryItem>|null
     */
    public function listForMember(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        int $offset,
        int $limit,
    ): ?array;
}
