<?php

declare(strict_types=1);

namespace App\Task\Application;

use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;
use App\Task\Domain\Repository\TaskSeriesRepository;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;

/**
 * Lists and manages the numbering series of a workspace.
 */
final readonly class TaskSeriesUseCases
{
    /** Receives the series reader and the workspace-scoped write port. */
    public function __construct(private TaskSeriesRepository $series, private TaskSeriesWriter $writes)
    {
    }

    /**
     * Retrieves the series available to a workspace member in display order.
     *
     * @return list<TaskSeries>|null
     */
    public function list(int $userId, string $workspaceUuid): ?array
    {
        return $this->series->listForMember($userId, $workspaceUuid);
    }

    /** Adds a custom numbering series when its prefix is available. */
    public function create(
        int $ownerId,
        string $workspaceUuid,
        TaskSeriesPrefix $prefix,
        TaskSeriesName $name,
    ): ?TaskSeries {
        $series = $this->writes->forOwner(
            $ownerId,
            $workspaceUuid,
            function () use ($workspaceUuid, $prefix, $name): TaskSeries|false {
                if ($this->writes->prefixExists($workspaceUuid, $prefix)) {
                    return false;
                }

                $series = TaskSeries::create($workspaceUuid, $prefix, $name);
                $this->writes->add($series);

                return $series;
            },
        );

        if ($series === false) {
            throw new TaskSeriesPrefixTaken('This prefix is already used in the workspace.');
        }

        return $series;
    }

    /** Changes a series name without altering existing keys. */
    public function rename(int $ownerId, string $workspaceUuid, string $seriesUuid, TaskSeriesName $name): ?TaskSeries
    {
        return $this->writes->forOwner(
            $ownerId,
            $workspaceUuid,
            function () use ($workspaceUuid, $seriesUuid, $name): ?TaskSeries {
                $series = $this->writes->lockSeries($workspaceUuid, $seriesUuid);
                $series?->rename($name);

                return $series;
            },
        );
    }
}
