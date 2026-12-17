<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Command\RenameTaskSeriesCommand;
use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Domain\Entity\TaskSeries;

/** Changes the display name of a numbering series. */
final readonly class RenameTaskSeriesHandler
{
    /** Receives the port used to lock the workspace and series. */
    public function __construct(private TaskSeriesWriter $series)
    {
    }

    /** Renames an owned series without altering existing keys. */
    public function __invoke(RenameTaskSeriesCommand $command): ?TaskSeries
    {
        return $this->series->forOwner(
            $command->ownerId,
            $command->workspaceUuid,
            function () use ($command): ?TaskSeries {
                $series = $this->series->lockSeries($command->workspaceUuid, $command->seriesUuid);
                $series?->rename($command->name);

                return $series;
            },
        );
    }
}
