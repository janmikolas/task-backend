<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Auth\Domain\Entity\User;
use App\Shared\Domain\ValueObject\Uuid;
use App\Task\Domain\Entity\Task;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use App\Task\Infrastructure\Doctrine\DoctrineTaskHistory;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use PHPUnit\Framework\TestCase;

/** Checks the persistence invariant for authors of task revisions. */
final class DoctrineTaskHistoryTest extends TestCase
{
    /** Stops before persisting a revision if its author cannot be found. */
    public function testRequiresPersistedAuthorBeforeRecordingRevision(): void
    {
        $entities = $this->createMock(EntityManagerInterface::class);
        $entities->expects(self::once())->method('find')->with(User::class, 42)->willReturn(null);
        $entities->expects(self::never())->method('persist');
        $history = new DoctrineTaskHistory($entities);
        $task = Task::create(
            TaskSeries::createDefault(Uuid::generate(), 'TASK-', 1),
            new TaskTitle('Draft release notes'),
            new TaskDescription(''),
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A task revision requires a persisted author.');

        $history->record($task, 42, []);
    }
}
