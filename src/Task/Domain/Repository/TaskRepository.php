<?php

declare(strict_types=1);

namespace App\Task\Domain\Repository;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;

/**
 * Stores tasks in the context of workspace membership and ownership.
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

    /**
     * Allocates a number from the selected or default series and creates the task atomically.
     */
    public function createForWriter(
        int $userId,
        string $workspaceUuid,
        TaskTitle $title,
        TaskDescription $description,
        ?string $seriesUuid = null,
    ): ?Task;

    /**
     * Applies the supplied fields to a task in the caller's workspace.
     *
     * @param array{title?: TaskTitle, description?: TaskDescription, done?: bool} $changes
     */
    public function updateForWriter(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        array $changes,
        ?int $expectedVersion = null,
    ): ?Task;

    /**
     * Marks a task in the caller's workspace as deleted.
     */
    public function deleteForWriter(int $userId, string $workspaceUuid, string $taskUuid): bool;
}
