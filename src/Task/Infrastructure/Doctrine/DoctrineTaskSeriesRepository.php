<?php

declare(strict_types=1);

namespace App\Task\Infrastructure\Doctrine;

use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;
use App\Task\Domain\Repository\TaskSeriesRepository;
use App\Task\Domain\TaskSeriesPrefix;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Closure;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;

/**
 * Stores workspace task series using Doctrine ORM.
 */
final readonly class DoctrineTaskSeriesRepository implements TaskSeriesRepository, TaskSeriesWriter
{
    /**
     * Uses workspace-scoped storage for listing and creation.
     */
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Lists a member's accessible series with the default first.
     *
     * @return list<TaskSeries>|null
     */
    public function listForMember(int $userId, string $workspaceUuid): ?array
    {
        $series = $this->entityManager->createQuery(
            'SELECT s FROM ' . TaskSeries::class . ' s '
            . 'WHERE s.workspaceUuid = :workspace AND EXISTS ('
            . 'SELECT m.userId FROM ' . WorkspaceMember::class . ' m '
            . 'WHERE m.workspaceUuid = s.workspaceUuid AND m.userId = :userId) '
            . 'ORDER BY s.isDefault DESC, s.prefix',
        )
            ->setParameter('workspace', $workspaceUuid)
            ->setParameter('userId', $userId)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        return $series === [] ? null : $series;
    }

    /**
     * Runs the owner-scoped operation and translates unique prefix violations after rollback.
     *
     * @param Closure(): T $operation
     *
     * @return T|null
     *
     * @template T
     */
    public function forOwner(int $ownerId, string $workspaceUuid, Closure $operation): mixed
    {
        try {
            return $this->entityManager->wrapInTransaction(
                fn (): mixed => $this->lockOwnedWorkspace($ownerId, $workspaceUuid) ? $operation() : null,
            );
        } catch (UniqueConstraintViolationException $exception) {
            throw new TaskSeriesPrefixTaken('This prefix is already used in the workspace.', 0, $exception);
        }
    }

    /**
     * Loads and locks the series within the current transaction.
     */
    public function lockSeries(string $workspaceUuid, string $seriesUuid): ?TaskSeries
    {
        return $this->entityManager->createQuery(
            'SELECT s FROM ' . TaskSeries::class . ' s WHERE s.uuid = :series AND s.workspaceUuid = :workspace',
        )
            ->setParameter('series', $seriesUuid)
            ->setParameter('workspace', $workspaceUuid)
            ->setHint(Query::HINT_REFRESH, true)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult(Query::HYDRATE_OBJECT);
    }

    /**
     * Schedules a new series for insertion inside the transaction.
     */
    public function add(TaskSeries $series): void
    {
        $this->entityManager->persist($series);
    }

    /**
     * Checks the same normalized prefix as the unique database index.
     */
    public function prefixExists(string $workspaceUuid, TaskSeriesPrefix $prefix): bool
    {
        return $this->entityManager->createQuery(
            'SELECT s.uuid FROM ' . TaskSeries::class . ' s WHERE s.workspaceUuid = :workspace '
            . "AND LOWER(TRIM(TRAILING '0123456789' FROM s.prefix)) = LOWER(TRIM(TRAILING '0123456789' FROM :prefix))",
        )
            ->setParameter('workspace', $workspaceUuid)
            ->setParameter('prefix', $prefix->value())
            ->setMaxResults(1)
            ->getOneOrNullResult() !== null;
    }

    /**
     * Serializes series changes for workspaces owned by the caller.
     */
    private function lockOwnedWorkspace(int $ownerId, string $workspaceUuid): bool
    {
        $workspace = $this->entityManager->find(Workspace::class, $workspaceUuid, LockMode::PESSIMISTIC_WRITE);

        return $workspace !== null && $workspace->isOwnedBy($ownerId);
    }
}
