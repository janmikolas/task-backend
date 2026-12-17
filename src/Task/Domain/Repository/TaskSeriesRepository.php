<?php

declare(strict_types=1);

namespace App\Task\Domain\Repository;

use App\Task\Domain\Entity\TaskSeries;

/**
 * Reads a workspace's task numbering series.
 */
interface TaskSeriesRepository
{
    /**
     * Lists series available to a workspace member, with the default series first.
     *
     * @return list<TaskSeries>|null
     */
    public function listForMember(int $userId, string $workspaceUuid): ?array;
}
