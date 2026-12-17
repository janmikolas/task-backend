<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Application\Command\UpdateTaskCommand;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Covers partial update input when a caller invokes the use case outside HTTP. */
final class UpdateTaskCommandTest extends TestCase
{
    private const string WORKSPACE_UUID = '00000000-0000-4000-8000-000000000001';

    private const string TASK_UUID = '00000000-0000-4000-8000-000000000002';

    /** Rejects a command that specifies no editable field. */
    public function testRejectsAnEmptyUpdate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Supply one or more editable task fields.');

        new UpdateTaskCommand(1, self::WORKSPACE_UUID, self::TASK_UUID);
    }

    /** Preserves an explicit request to reopen a task. */
    public function testKeepsFalseAsAnExplicitChange(): void
    {
        $command = new UpdateTaskCommand(1, self::WORKSPACE_UUID, self::TASK_UUID, done: false);

        self::assertSame([
            'done' => false,
        ], $command->changes());
    }
}
