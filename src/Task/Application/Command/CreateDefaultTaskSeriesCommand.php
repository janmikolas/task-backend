<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

/** Requests the initial numbering series for a new workspace. */
final readonly class CreateDefaultTaskSeriesCommand
{
    /** Identifies the workspace being provisioned. */
    public function __construct(public string $workspaceUuid)
    {
    }
}
