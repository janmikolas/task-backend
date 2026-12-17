<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

use App\Task\Domain\ValueObject\TaskSeriesName;

/** Requests a new display name for a numbering series. */
final readonly class RenameTaskSeriesCommand
{
    /** Identifies the series and the owner requesting the name change. */
    public function __construct(
        public int $ownerId,
        public string $workspaceUuid,
        public string $seriesUuid,
        public TaskSeriesName $name,
    ) {
    }
}
