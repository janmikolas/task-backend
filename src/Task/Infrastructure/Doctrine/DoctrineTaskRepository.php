<?php

declare(strict_types=1);

namespace App\Task\Infrastructure\Doctrine;

use App\Task\Domain\Entity\Task;
use App\Task\Domain\Entity\TaskSeries;
use App\Task\Domain\Repository\TaskRepository;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Domain\WorkspaceMemberRole;
use DateTimeImmutable;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;

/**
 * Stores workspace tasks, their counters and their revisions through Doctrine ORM.
 *
 * @phpstan-import-type TaskRevision from TaskRepository
 */
final readonly class DoctrineTaskRepository implements TaskRepository
{
    /**
     * Shares one entity manager for task, series and history writes.
     */
    public function __construct(
        private EntityManagerInterface $entities,
        private DoctrineTaskHistory $history,
    ) {
    }

    /**
     * Lists tasks by series and distinguishes empty results from inaccessible ones.
     *
     * @return list<Task>|null
     */
    public function listForMember(
        int $userId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $seriesUuid = null,
    ): ?array {
        $query = $this->readableTasks($userId, $workspaceUuid)
            ->innerJoin(TaskSeries::class, 's', 'WITH', 's.uuid = t.seriesUuid AND s.workspaceUuid = t.workspaceUuid')
            ->orderBy('s.isDefault', 'DESC')
            ->addOrderBy('s.prefix', 'ASC')
            ->addOrderBy('t.taskNumber', 'ASC')
            ->addOrderBy('t.uuid', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if ($seriesUuid !== null) {
            $query->andWhere('s.uuid = :series')->setParameter('series', $seriesUuid);
        }

        $tasks = $query->getQuery()->setHint(Query::HINT_REFRESH, true)->getResult();

        return $tasks !== [] || $this->hasReadableSeries($userId, $workspaceUuid, $seriesUuid) ? $tasks : null;
    }

    /**
     * Finds an accessible task by its UUID.
     */
    public function findForMember(int $userId, string $workspaceUuid, string $taskUuid): ?Task
    {
        $query = $this->entities->createQuery(
            'SELECT t FROM ' . Task::class . ' t '
            . 'INNER JOIN ' . WorkspaceMember::class . ' m WITH m.workspaceUuid = t.workspaceUuid '
            . 'WHERE t.workspaceUuid = :workspace AND m.userId = :member AND t.uuid = :task AND t.deletedAt IS NULL',
        );
        $query->setParameter('workspace', $workspaceUuid);
        $query->setParameter('member', $userId);
        $query->setParameter('task', $taskUuid);
        $query->setHint(Query::HINT_REFRESH, true);

        return $query->getOneOrNullResult(Query::HYDRATE_OBJECT);
    }

    /**
     * Returns the recorded history of an accessible task.
     *
     * @return list<TaskRevision>|null
     */
    public function historyForMember(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        int $offset,
        int $limit,
    ): ?array {
        return $this->history->listForMember($userId, $workspaceUuid, $taskUuid, $offset, $limit);
    }

    /**
     * Allocates a number under the series lock and commits the task and revision together.
     */
    public function createForWriter(
        int $userId,
        string $workspaceUuid,
        TaskTitle $title,
        TaskDescription $description,
        ?string $seriesUuid = null,
    ): ?Task {
        return $this->entities->getConnection()->transactional(
            function () use ($userId, $workspaceUuid, $title, $description, $seriesUuid): ?Task {
                if (!$this->hasWriterAccess($userId, $workspaceUuid)) {
                    return null;
                }

                $series = $this->lockSeries($workspaceUuid, $seriesUuid);

                if ($series === null) {
                    return null;
                }

                $task = Task::create($series, $title, $description);
                $this->entities->persist($task);
                $this->entities->flush();
                $this->history->record($task, $userId, []);
                $this->entities->flush();

                return $task;
            },
        );
    }

    /**
     * Locks the task while checking its version, applying changes and recording history.
     *
     * @param array{title?: TaskTitle, description?: TaskDescription, done?: bool} $changes
     */
    public function updateForWriter(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        array $changes,
        ?int $expectedVersion = null,
    ): ?Task {
        return $this->entities->getConnection()->transactional(
            function () use ($userId, $workspaceUuid, $taskUuid, $changes, $expectedVersion): ?Task {
                $task = $this->lockTaskForWriter($userId, $workspaceUuid, $taskUuid);

                if ($task === null) {
                    return null;
                }

                $revision = $task->update($changes, $expectedVersion);

                if ($revision !== []) {
                    $this->history->record($task, $userId, $revision);
                    $this->entities->flush();
                }

                return $task;
            },
        );
    }

    /**
     * Marks an accessible task as deleted while keeping its history and assigned number.
     */
    public function deleteForWriter(int $userId, string $workspaceUuid, string $taskUuid): bool
    {
        return $this->entities->getConnection()->transactional(
            function () use ($userId, $workspaceUuid, $taskUuid): bool {
                $task = $this->lockTaskForWriter($userId, $workspaceUuid, $taskUuid);

                if ($task === null) {
                    return false;
                }

                $task->markDeleted(new DateTimeImmutable());
                $this->entities->flush();

                return true;
            },
        );
    }

    /**
     * Restricts task reads to current members of the requested workspace.
     */
    private function readableTasks(int $userId, string $workspaceUuid): QueryBuilder
    {
        return $this->entities->createQueryBuilder()
            ->select('t')
            ->from(Task::class, 't')
            ->innerJoin(WorkspaceMember::class, 'm', 'WITH', 'm.workspaceUuid = t.workspaceUuid')
            ->where('t.workspaceUuid = :workspace AND m.userId = :member AND t.deletedAt IS NULL')
            ->setParameter('workspace', $workspaceUuid)
            ->setParameter('member', $userId);
    }

    /**
     * Verifies access when the task result is empty, including an explicit series filter.
     */
    private function hasReadableSeries(int $userId, string $workspaceUuid, ?string $seriesUuid): bool
    {
        $query = $this->entities->createQueryBuilder()
            ->select('s.uuid')
            ->from(TaskSeries::class, 's')
            ->innerJoin(WorkspaceMember::class, 'm', 'WITH', 'm.workspaceUuid = s.workspaceUuid')
            ->where('s.workspaceUuid = :workspace AND m.userId = :member')
            ->setParameter('workspace', $workspaceUuid)
            ->setParameter('member', $userId)
            ->setMaxResults(1);

        if ($seriesUuid !== null) {
            $query->andWhere('s.uuid = :series')->setParameter('series', $seriesUuid);
        }

        return $query->getQuery()->getOneOrNullResult() !== null;
    }

    /**
     * Locks the workspace and membership in the same order used for membership writes.
     */
    private function hasWriterAccess(int $userId, string $workspaceUuid): bool
    {
        $workspace = $this->entities->find(Workspace::class, $workspaceUuid, LockMode::PESSIMISTIC_READ);

        if ($workspace === null) {
            return false;
        }

        $member = $this->entities->find(WorkspaceMember::class, [
            'workspaceUuid' => $workspaceUuid,
            'userId' => $userId,
        ], LockMode::PESSIMISTIC_READ);

        return $member !== null && ($workspace->isOwnedBy($userId) || $member->role() === WorkspaceMemberRole::Editor);
    }

    /**
     * Locks either the workspace default or the requested series.
     */
    private function lockSeries(string $workspaceUuid, ?string $seriesUuid): ?TaskSeries
    {
        $query = $this->entities->createQuery(
            'SELECT s FROM ' . TaskSeries::class . ' s WHERE s.workspaceUuid = :workspace '
            . ($seriesUuid === null ? 'AND s.isDefault = true' : 'AND s.uuid = :series'),
        );
        $query->setParameter('workspace', $workspaceUuid);

        if ($seriesUuid !== null) {
            $query->setParameter('series', $seriesUuid);
        }

        $query->setHint(Query::HINT_REFRESH, true);
        $query->setLockMode(LockMode::PESSIMISTIC_WRITE);

        return $query->getOneOrNullResult(Query::HYDRATE_OBJECT);
    }

    /**
     * Authorizes and locks a task inside the current transaction.
     */
    private function lockTaskForWriter(int $userId, string $workspaceUuid, string $taskUuid): ?Task
    {
        if (!$this->hasWriterAccess($userId, $workspaceUuid)) {
            return null;
        }

        $query = $this->entities->createQuery(
            'SELECT t FROM ' . Task::class . ' t WHERE t.workspaceUuid = :workspace AND t.uuid = :task AND t.deletedAt IS NULL',
        );
        $query->setParameter('workspace', $workspaceUuid);
        $query->setParameter('task', $taskUuid);
        $query->setHint(Query::HINT_REFRESH, true);
        $query->setLockMode(LockMode::PESSIMISTIC_WRITE);

        return $query->getOneOrNullResult(Query::HYDRATE_OBJECT);
    }
}
