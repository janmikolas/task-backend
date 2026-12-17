<?php

declare(strict_types=1);

namespace App\Task\Application\QueryHandler;

use App\Task\Application\Dto\TaskHistoryItem;
use App\Task\Application\Port\TaskHistoryReader;

/**
 * Lists saved revisions of a task for a workspace member.
 */
final readonly class ListTaskHistoryHandler
{
    /** Receives the workspace-scoped history reader. */
    public function __construct(private TaskHistoryReader $history)
    {
    }

    /**
     * Retrieves a page of revisions for a readable task.
     *
     * @return array{items: list<TaskHistoryItem>, hasMore: bool}|null
     */
    public function __invoke(int $userId, string $workspaceUuid, string $taskUuid, int $offset, int $limit): ?array
    {
        $history = $this->history->listForMember($userId, $workspaceUuid, $taskUuid, $offset, $limit + 1);

        return $history === null ? null : [
            'items' => array_slice($history, 0, $limit),
            'hasMore' => count($history) > $limit,
        ];
    }
}
