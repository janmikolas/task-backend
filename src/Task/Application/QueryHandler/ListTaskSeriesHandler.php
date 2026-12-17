<?php

declare(strict_types=1);

namespace App\Task\Application\QueryHandler;

use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Repository\TaskSeriesRepository;

/** Lists the numbering series available to a workspace member. */
final readonly class ListTaskSeriesHandler
{
    /** Receives the workspace-scoped series reader. */
    public function __construct(private TaskSeriesRepository $series)
    {
    }

    /**
     * Retrieves the series in display order.
     *
     * @return list<TaskSeries>|null
     */
    public function __invoke(int $userId, string $workspaceUuid): ?array
    {
        return $this->series->listForMember($userId, $workspaceUuid);
    }
}
