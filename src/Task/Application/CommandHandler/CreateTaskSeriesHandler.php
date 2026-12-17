<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Command\CreateTaskSeriesCommand;
use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;

/** Adds a numbering series to a workspace owned by the caller. */
final readonly class CreateTaskSeriesHandler
{
    /** Receives the port that serializes changes to task series. */
    public function __construct(private TaskSeriesWriter $series)
    {
    }

    /** Creates the series when its prefix is available in the locked workspace. */
    public function __invoke(CreateTaskSeriesCommand $command): ?TaskSeries
    {
        $series = $this->series->forOwner(
            $command->ownerId,
            $command->workspaceUuid,
            function () use ($command): TaskSeries|false {
                if ($this->series->prefixExists($command->workspaceUuid, $command->prefix)) {
                    return false;
                }

                $series = TaskSeries::create($command->workspaceUuid, $command->prefix, $command->name);
                $this->series->add($series);

                return $series;
            },
        );

        if ($series === false) {
            throw new TaskSeriesPrefixTaken('This prefix is already used in the workspace.');
        }

        return $series;
    }
}
