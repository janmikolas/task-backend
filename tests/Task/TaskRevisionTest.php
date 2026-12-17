<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Entity\TaskRevision;
use LogicException;
use PHPUnit\Framework\TestCase;

/** Covers the timestamp invariant of a saved task revision. */
final class TaskRevisionTest extends TestCase
{
    /** A revision requires its database-assigned timestamp before it can be read. */
    public function testRequiresTheRecordedTimestamp(): void
    {
        $revision = new TaskRevision('00000000-0000-4000-8000-000000000001', 1, 'author', []);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A saved task revision must have a timestamp.');

        $revision->changedAt();
    }
}
