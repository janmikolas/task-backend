<?php

declare(strict_types=1);

namespace App\Task\Domain\Entity;

use App\Shared\Domain\ValueObject\Uuid;
use App\Task\Domain\Exception\TaskVersionConflict;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use DateTimeImmutable;
use LogicException;

/**
 * A task with a stable identity and a workspace-local display key.
 */
final class Task
{
    /** The time this task was removed from the workspace views. */
    private ?DateTimeImmutable $deletedAt = null;

    /**
     * Initializes a task with its allocated identity and series number.
     */
    private function __construct(
        public readonly string $uuid,
        public readonly string $workspaceUuid,
        public readonly string $seriesUuid,
        public readonly int $taskNumber,
        public readonly string $key,
        public private(set) string $title,
        public private(set) string $description,
        public private(set) bool $done,
        public private(set) int $version,
    ) {
    }

    /**
     * Assigns a fresh identity and allocates its display key from the workspace series.
     */
    public static function create(
        TaskSeries $series,
        TaskTitle $title,
        TaskDescription $description,
    ): self {
        $number = $series->allocateNumber();

        return new self(
            Uuid::generate(),
            $series->workspaceUuid,
            $series->uuid,
            $number,
            $series->prefix . str_pad((string) $number, $series->digitCount, '0', STR_PAD_LEFT),
            $title->value,
            $description->value,
            false,
            1,
        );
    }

    /**
     * Applies changes to the expected version and returns the fields changed by the operation.
     *
     * @param array{title?: TaskTitle, description?: TaskDescription, done?: bool} $changes
     *
     * @return list<array{field: 'title'|'description'|'done', before: string|bool, after: string|bool}>
     */
    public function update(array $changes, ?int $expectedVersion): array
    {
        if ($this->deletedAt !== null) {
            throw new LogicException('A deleted task cannot be updated.');
        }

        if ($expectedVersion !== null && $expectedVersion !== $this->version) {
            throw new TaskVersionConflict();
        }

        $revision = [];

        if (isset($changes['title']) && $this->title !== $changes['title']->value) {
            $revision[] = [
                'field' => 'title',
                'before' => $this->title,
                'after' => $changes['title']->value,
            ];
            $this->title = $changes['title']->value;
        }

        if (isset($changes['description']) && $this->description !== $changes['description']->value) {
            $revision[] = [
                'field' => 'description',
                'before' => $this->description,
                'after' => $changes['description']->value,
            ];
            $this->description = $changes['description']->value;
        }

        if (isset($changes['done']) && $this->done !== $changes['done']) {
            $revision[] = [
                'field' => 'done',
                'before' => $this->done,
                'after' => $changes['done'],
            ];
            $this->done = $changes['done'];
        }

        if ($revision !== []) {
            ++$this->version;
        }

        return $revision;
    }

    /**
     * Hides the task and records when it was deleted.
     */
    public function markDeleted(DateTimeImmutable $at): void
    {
        $this->deletedAt ??= $at;
    }
}
