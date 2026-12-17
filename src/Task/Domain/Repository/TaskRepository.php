<?php

declare(strict_types=1);

namespace App\Task\Domain\Repository;

use App\Task\Domain\Entity\Task;

/**
 * Reads tasks and history in the context of workspace membership.
 *
 * @phpstan-type TaskChange array{field: 'title'|'description'|'done', before: string|bool, after: string|bool}
 * @phpstan-type TaskRevision array{version: int, author: string, changedAt: string, changes: list<TaskChange>}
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

    /**
     * Lists an accessible task's revisions, most recent first.
     *
     * @return list<TaskRevision>|null
     */
    public function historyForMember(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        int $offset,
        int $limit,
    ): ?array;
}
