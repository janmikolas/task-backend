<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Auth\Domain\Entity\User;
use App\Shared\Domain\ValueObject\Uuid;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;
use App\Task\Infrastructure\Doctrine\DoctrineTaskSeriesRepository;
use App\Tests\Support\ApiTestCase;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/** Covers task persistence behavior when a workspace or a database invariant rejects a write. */
final class TaskPersistenceApiTest extends ApiTestCase
{
    /** Rejects a write to a workspace that does not exist. */
    public function testCannotCreateTaskInMissingWorkspace(): void
    {
        $this->register('task-missing-workspace-owner');

        $this->client->jsonRequest('POST', '/api/workspaces/' . Uuid::generate() . '/tasks', [
            'title' => 'Draft release notes',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /** Translates a prefix violation discovered by PostgreSQL when the transaction flushes. */
    public function testTranslatesPrefixConflictRaisedByPostgreSql(): void
    {
        $username = 'series-constraint-owner';
        $this->register($username);
        $workspaceUuid = $this->ownerWorkspaceUuid();
        $entities = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entities);
        $owner = $entities->getRepository(User::class)->findOneBy([
            'username' => $username,
        ]);
        self::assertInstanceOf(User::class, $owner);

        $series = TaskSeries::create($workspaceUuid, new TaskSeriesPrefix('task'), new TaskSeriesName('Duplicate'));
        $repository = new DoctrineTaskSeriesRepository($entities);

        try {
            $repository->forOwner(
                $owner->persistedId(),
                $workspaceUuid,
                static function () use ($repository, $series): void {
                    $repository->add($series);
                },
            );
        } catch (TaskSeriesPrefixTaken $exception) {
            self::assertInstanceOf(UniqueConstraintViolationException::class, $exception->getPrevious());

            return;
        }

        self::fail('PostgreSQL accepted a duplicate task series prefix.');
    }
}
