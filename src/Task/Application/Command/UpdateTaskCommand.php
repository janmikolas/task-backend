<?php

declare(strict_types=1);

namespace App\Task\Application\Command;

use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use InvalidArgumentException;

/** Carries a partial task update and its optional expected version. */
final readonly class UpdateTaskCommand
{
    /** Captures the actor, task identity, and supplied changes. */
    public function __construct(
        public int $userId,
        public string $workspaceUuid,
        public string $taskUuid,
        public ?TaskTitle $title = null,
        public ?TaskDescription $description = null,
        public ?bool $done = null,
        public ?int $expectedVersion = null,
    ) {
        if ($title === null && $description === null && $done === null) {
            throw new InvalidArgumentException('Supply one or more editable task fields.');
        }
    }

    /**
     * Returns only the fields supplied for the domain update.
     *
     * @return array{title?: TaskTitle, description?: TaskDescription, done?: bool}
     */
    public function changes(): array
    {
        return array_filter([
            'title' => $this->title,
            'description' => $this->description,
            'done' => $this->done,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
