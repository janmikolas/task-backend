<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;

/** Requests an additional numbering series in a workspace. */
final readonly class CreateTaskSeriesCommand
{
    /** The display name, derived from the prefix when omitted. */
    public TaskSeriesName $name;

    /** Captures the owner, workspace, and numbering series details. */
    public function __construct(
        public int $ownerId,
        public string $workspaceUuid,
        public TaskSeriesPrefix $prefix,
        ?TaskSeriesName $name = null,
    ) {
        $this->name = $name ?? new TaskSeriesName(TaskSeriesPrefix::defaultName($prefix->value()));
    }
}
