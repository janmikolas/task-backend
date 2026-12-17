<?php

declare(strict_types=1);

namespace App\Task\Application\QueryHandler;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Repository\TaskRepository;

/** Lists readable tasks in series and task-number order. */
final readonly class ListTasksHandler
{
    /** Receives the workspace-scoped task reader. */
    public function __construct(private TaskRepository $tasks)
    {
    }

    /**
     * Retrieves a page of tasks with an optional series filter.
     *
     * @return array{items: list<Task>, hasMore: bool}|null
     */
    public function __invoke(int $userId, string $workspaceUuid, int $offset, int $limit, ?string $seriesUuid): ?array
    {
        $tasks = $this->tasks->listForMember($userId, $workspaceUuid, $offset, $limit + 1, $seriesUuid);

        return $tasks === null ? null : [
            'items' => array_slice($tasks, 0, $limit),
            'hasMore' => count($tasks) > $limit,
        ];
    }
}
