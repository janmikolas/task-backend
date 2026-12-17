<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use UnexpectedValueException;

/** Covers the invariants enforced when updating tasks and allocating task numbers. */
final class TaskEntityTest extends TestCase
{
    private const string WORKSPACE_UUID = '00000000-0000-4000-8000-000000000001';

    /** A task marked as deleted rejects updates at the domain boundary. */
    public function testRejectsChangesToADeletedTask(): void
    {
        $series = TaskSeries::createDefault(self::WORKSPACE_UUID, 'TASK-', 1);
        $task = Task::create($series, new TaskTitle('Draft'), new TaskDescription(''));
        $task->markDeleted(new DateTimeImmutable('2026-01-01T10:00:00Z'));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A deleted task cannot be updated.');

        $task->update([
            'done' => true,
        ], $task->version);
    }

    /** A series loaded with a corrupt counter refuses to allocate an invalid number. */
    public function testRejectsAnInvalidPersistedSeriesCounter(): void
    {
        $series = TaskSeries::createDefault(self::WORKSPACE_UUID, 'TASK-', 1);
        new ReflectionProperty(TaskSeries::class, 'nextNumber')->setValue($series, 0);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Invalid task series returned by the database.');

        $series->allocateNumber();
    }
}
