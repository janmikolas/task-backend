<?php

declare(strict_types=1);

namespace App\Task\Domain\Entity;

use App\Shared\Domain\ValueObject\Uuid;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;
use InvalidArgumentException;
use UnexpectedValueException;

use function trim;

/**
 * A workspace's independently numbered task series.
 */
final class TaskSeries
{
    /** The next number available in the series. */
    private int $nextNumber = 1;

    /**
     * Initializes a series and its counter.
     */
    private function __construct(
        public readonly string $uuid,
        public readonly string $workspaceUuid,
        private string $name,
        public readonly string $prefix,
        public readonly int $digitCount,
        public readonly bool $isDefault,
    ) {
        if (trim($prefix) === '' || $digitCount < 1) {
            throw new InvalidArgumentException('Task keys require a prefix and a positive digit count.');
        }
    }

    /**
     * Starts the workspace's default series with the configured numbering format.
     */
    public static function createDefault(string $workspaceUuid, string $prefix, int $digitCount): self
    {
        return new self(
            Uuid::generate(),
            $workspaceUuid,
            TaskSeriesPrefix::defaultName($prefix),
            $prefix,
            $digitCount,
            true,
        );
    }

    /**
     * Starts a named series with its own prefix and unpadded numbers.
     */
    public static function create(string $workspaceUuid, TaskSeriesPrefix $prefix, TaskSeriesName $name): self
    {
        return new self(Uuid::generate(), $workspaceUuid, $name->value, $prefix->value(), 1, false);
    }

    /**
     * Returns the display name.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Changes the display name without changing existing task keys.
     */
    public function rename(TaskSeriesName $name): void
    {
        $this->name = $name->value;
    }

    /**
     * Reserves the next number while the caller holds the series write lock.
     */
    public function allocateNumber(): int
    {
        if ($this->nextNumber < 1) {
            throw new UnexpectedValueException('Invalid task series returned by the database.');
        }

        $number = $this->nextNumber;
        ++$this->nextNumber;

        return $number;
    }
}
