<?php

declare(strict_types=1);

namespace App\Task\Application\Dto;

use App\Task\Domain\Entity\TaskRevision;
use DateTimeImmutable;

/**
 * Describes one saved revision in the task history.
 *
 * @phpstan-import-type TaskChange from TaskRevision
 */
final readonly class TaskHistoryItem
{
    /**
     * Captures the saved version, author, timestamp, and changes.
     *
     * @param list<TaskChange> $changes
     */
    public function __construct(
        public int $version,
        public string $author,
        public DateTimeImmutable $changedAt,
        public array $changes,
    ) {
    }
}
