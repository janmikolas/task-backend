<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;

/** Requests a new task in the selected or default series. */
final readonly class CreateTaskCommand
{
    /** The initial description, which may be empty. */
    public TaskDescription $description;

    /** Captures the actor, workspace, and initial task fields. */
    public function __construct(
        public int $userId,
        public string $workspaceUuid,
        public TaskTitle $title,
        ?TaskDescription $description = null,
        public ?string $seriesUuid = null,
    ) {
        $this->description = $description ?? new TaskDescription('');
    }
}
