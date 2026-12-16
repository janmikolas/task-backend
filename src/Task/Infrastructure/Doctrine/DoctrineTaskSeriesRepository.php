<?php

declare(strict_types=1);

namespace App\Task\Infrastructure\Doctrine;

use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;
use App\Task\Domain\Repository\TaskSeriesRepository;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;

/**
 * Stores workspace task series using Doctrine ORM.
 */
final readonly class DoctrineTaskSeriesRepository implements TaskSeriesRepository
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
     * @return list<array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}>|null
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

        return $series === [] ? null : array_map(self::publicFields(...), $series);
    }

    /**
     * Creates a series and handles a prefix collision without aborting the ORM session.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}|null
     */
    public function createForOwner(
        int $ownerId,
        string $workspaceUuid,
        TaskSeriesPrefix $prefix,
        TaskSeriesName $name,
    ): ?array {
        try {
            $series = $this->entityManager->wrapInTransaction(
                function () use ($ownerId, $workspaceUuid, $prefix, $name): TaskSeries|false|null {
                    if (!$this->lockOwnedWorkspace($ownerId, $workspaceUuid)) {
                        return null;
                    }

                    if ($this->prefixExists($workspaceUuid, $prefix)) {
                        return false;
                    }

                    $series = TaskSeries::create($workspaceUuid, $prefix, $name);
                    $this->entityManager->persist($series);

                    return $series;
                },
            );
        } catch (UniqueConstraintViolationException $exception) {
            throw new TaskSeriesPrefixTaken('This prefix is already used in the workspace.', 0, $exception);
        }

        if ($series === false) {
            throw new TaskSeriesPrefixTaken('This prefix is already used in the workspace.');
        }

        return $series === null ? null : self::publicFields($series);
    }

    /**
     * Updates the display name for a series within the owner's workspace.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}|null
     */
    public function renameForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $seriesUuid,
        TaskSeriesName $name,
    ): ?array {
        return $this->entityManager->wrapInTransaction(
            function () use ($ownerId, $workspaceUuid, $seriesUuid, $name): ?array {
                if (!$this->lockOwnedWorkspace($ownerId, $workspaceUuid)) {
                    return null;
                }

                $series = $this->entityManager->createQuery(
                    'SELECT s FROM ' . TaskSeries::class . ' s WHERE s.uuid = :series AND s.workspaceUuid = :workspace',
                )
                    ->setParameter('series', $seriesUuid)
                    ->setParameter('workspace', $workspaceUuid)
                    ->setHint(Query::HINT_REFRESH, true)
                    ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                    ->getOneOrNullResult(Query::HYDRATE_OBJECT);

                if ($series === null) {
                    return null;
                }

                $series->rename($name);

                return self::publicFields($series);
            },
        );
    }

    /**
     * Serializes series changes for workspaces owned by the caller.
     */
    private function lockOwnedWorkspace(int $ownerId, string $workspaceUuid): bool
    {
        $workspace = $this->entityManager->find(Workspace::class, $workspaceUuid, LockMode::PESSIMISTIC_WRITE);

        return $workspace !== null && $workspace->isOwnedBy($ownerId);
    }

    /**
     * Checks the same normalized prefix as the unique database index.
     */
    private function prefixExists(string $workspaceUuid, TaskSeriesPrefix $prefix): bool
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
     * Converts a series into the fields returned by the repository.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}
     */
    private static function publicFields(TaskSeries $series): array
    {
        return [
            'uuid' => $series->uuid,
            'name' => $series->name(),
            'prefix' => $series->prefix,
            'digitCount' => $series->digitCount,
            'isDefault' => $series->isDefault,
        ];
    }
}
