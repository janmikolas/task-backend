<?php

declare(strict_types=1);

namespace App\Task\Application\QueryHandler;

use App\Task\Domain\Repository\TaskRepository;

/**
 * Lists saved revisions of a task for a workspace member.
 *
 * @phpstan-import-type TaskRevision from TaskRepository
 */
final readonly class ListTaskHistoryHandler
{
    /** Receives the workspace-scoped task reader. */
    public function __construct(private TaskRepository $tasks)
    {
    }

    /**
     * Retrieves a page of revisions for a readable task.
     *
     * @return array{items: list<TaskRevision>, hasMore: bool}|null
     */
    public function __invoke(int $userId, string $workspaceUuid, string $taskUuid, int $offset, int $limit): ?array
    {
        $history = $this->tasks->historyForMember($userId, $workspaceUuid, $taskUuid, $offset, $limit + 1);

        return $history === null ? null : [
            'items' => array_slice($history, 0, $limit),
            'hasMore' => count($history) > $limit,
        ];
    }
}
