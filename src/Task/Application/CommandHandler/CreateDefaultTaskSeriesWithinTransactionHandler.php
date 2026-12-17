<?php

declare(strict_types=1);

namespace App\Task\Application\CommandHandler;

use App\Task\Application\Command\CreateDefaultTaskSeriesCommand;
use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Domain\Entity\TaskSeries;

/** Creates the initial series as part of workspace provisioning. */
final readonly class CreateDefaultTaskSeriesWithinTransactionHandler
{
    /** Receives the series writer and configured numbering defaults. */
    public function __construct(
        private TaskSeriesWriter $series,
        private string $prefix,
        private int $digitCount,
    ) {
    }

    /** Adds the default series inside the workspace creation transaction. */
    public function __invoke(CreateDefaultTaskSeriesCommand $command): void
    {
        $this->series->add(TaskSeries::createDefault($command->workspaceUuid, $this->prefix, $this->digitCount));
    }
}
