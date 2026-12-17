<?php

declare(strict_types=1);

namespace App\Task\Infrastructure\Doctrine;

use App\Auth\Domain\Entity\User;
use App\Task\Domain\Entity\Task;
use App\Task\Domain\Entity\TaskRevision;
use App\Task\Domain\Repository\TaskRepository;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

/**
 * Stores and reads task history in the context of workspace membership.
 *
 * @phpstan-import-type TaskChange from TaskRepository
 * @phpstan-import-type TaskRevision from TaskRepository as TaskRevisionData
 */
final readonly class DoctrineTaskHistory
{
    private const string ACCESSIBLE_TASK = 'SELECT t.uuid FROM ' . Task::class . ' t '
        . 'WHERE t.workspaceUuid = :workspace AND t.uuid = :task AND t.deletedAt IS NULL AND EXISTS ('
        . 'SELECT m.userId FROM ' . WorkspaceMember::class . ' m '
        . 'WHERE m.workspaceUuid = t.workspaceUuid AND m.userId = :userId)';

    /**
     * Uses the task repository's entity manager so both writes share a transaction.
     */
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Reads revisions for a workspace member and distinguishes an empty history from an inaccessible task.
     *
     * @return list<TaskRevisionData>|null
     */
    public function listForMember(
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
        int $offset,
        int $limit,
    ): ?array {
        $parameters = [
            'workspace' => $workspaceUuid,
            'task' => $taskUuid,
            'userId' => $userId,
        ];
        $revisions = $this->entityManager->createQuery(
            'SELECT r FROM ' . TaskRevision::class . ' r WHERE r.taskUuid = :task '
            . 'AND EXISTS (' . self::ACCESSIBLE_TASK . ') ORDER BY r.version DESC',
        )->setParameters($parameters)->setFirstResult($offset)->setMaxResults($limit)->getResult();

        if ($revisions !== []) {
            return array_map(self::publicFields(...), $revisions);
        }

        $accessible = $this->entityManager->createQuery(self::ACCESSIBLE_TASK)
            ->setParameters($parameters)
            ->getOneOrNullResult(AbstractQuery::HYDRATE_SINGLE_SCALAR);

        return $accessible === null ? null : [];
    }

    /**
     * Records the current account name and the fields changed by this revision.
     *
     * @param list<TaskChange> $changes
     */
    public function record(Task $task, int $userId, array $changes): void
    {
        $author = $this->entityManager->find(User::class, $userId);

        if ($author === null) {
            throw new LogicException('A task revision requires a persisted author.');
        }

        $this->entityManager->persist(new TaskRevision(
            $task->uuid,
            $task->version,
            $author->getUserIdentifier(),
            $changes,
        ));
    }

    /**
     * Returns the public fields of a saved task revision.
     *
     * @return TaskRevisionData
     */
    private static function publicFields(TaskRevision $revision): array
    {
        return [
            'version' => $revision->version,
            'author' => $revision->author,
            'changedAt' => $revision->changedAt()->format(DATE_ATOM),
            'changes' => $revision->changes,
        ];
    }
}
