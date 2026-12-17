<?php

declare(strict_types=1);

namespace App\Task\Domain\Entity;

use DateTimeImmutable;
use LogicException;

/**
 * A saved version of a task and the fields changed by that version.
 *
 * @phpstan-type TaskChange array{field: 'title'|'description'|'done', before: string|bool, after: string|bool}
 */
final class TaskRevision
{
    /** The time assigned by the database when this revision was recorded. */
    private ?DateTimeImmutable $changedAt = null;

    /**
     * Captures the task version, the author's saved name and the changes.
     *
     * @param list<TaskChange> $changes
     */
    public function __construct(
        public readonly string $taskUuid,
        public readonly int $version,
        public readonly string $author,
        public readonly array $changes,
    ) {
    }

    /**
     * Returns the timestamp of a recorded revision.
     */
    public function changedAt(): DateTimeImmutable
    {
        return $this->changedAt ?? throw new LogicException('A saved task revision must have a timestamp.');
    }
}
