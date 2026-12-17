<?php

declare(strict_types=1);

namespace App\Task\Application\Query;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Repository\TaskRepository;

/**
 * Retrieves tasks and their history for workspace members.
 *
 * @phpstan-import-type TaskRevision from TaskRepository
 */
final readonly class TaskQueries
{
    /** Receives the workspace-scoped task reader. */
    public function __construct(private TaskRepository $tasks)
    {
    }

    /** Retrieves a task that the member can read. */
    public function get(int $userId, string $workspaceUuid, string $taskUuid): ?Task
    {
        return $this->tasks->findForMember($userId, $workspaceUuid, $taskUuid);
    }

    /**
     * Retrieves a page of readable tasks in series and task-number order.
     *
     * @return array{items: list<Task>, hasMore: bool}|null
     */
    public function list(int $userId, string $workspaceUuid, int $offset, int $limit, ?string $seriesUuid): ?array
    {
        $tasks = $this->tasks->listForMember($userId, $workspaceUuid, $offset, $limit + 1, $seriesUuid);

        return $tasks === null ? null : [
            'items' => array_slice($tasks, 0, $limit),
            'hasMore' => count($tasks) > $limit,
        ];
    }

    /**
     * Retrieves a page of revisions for a readable task.
     *
     * @return array{items: list<TaskRevision>, hasMore: bool}|null
     */
    public function history(int $userId, string $workspaceUuid, string $taskUuid, int $offset, int $limit): ?array
    {
        $history = $this->tasks->historyForMember($userId, $workspaceUuid, $taskUuid, $offset, $limit + 1);

        return $history === null ? null : [
            'items' => array_slice($history, 0, $limit),
            'hasMore' => count($history) > $limit,
        ];
    }
}
