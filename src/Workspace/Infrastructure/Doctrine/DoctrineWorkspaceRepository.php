<?php

declare(strict_types=1);

namespace App\Workspace\Infrastructure\Doctrine;

use App\Task\Domain\Entity\TaskSeries;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Persists personal workspaces and reads workspace listings from PostgreSQL.
 *
 * @phpstan-import-type WorkspaceListItem from WorkspaceRepository
 * @phpstan-import-type WorkspaceMemberListItem from WorkspaceRepository
 */
final readonly class DoctrineWorkspaceRepository implements WorkspaceRepository
{
    /**
     * Receives the entity manager shared with account registration.
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Stores a workspace and its first available task number.
     */
    public function addPersonal(string $uuid, int $ownerUserId, string $prefix, int $digitCount): void
    {
        $this->entityManager->persist(new Workspace($uuid, $ownerUserId));
        $this->entityManager->flush();
        $this->entityManager->persist(new WorkspaceMember($uuid, $ownerUserId));
        $this->entityManager->persist(TaskSeries::createDefault($uuid, $prefix, $digitCount));
        $this->entityManager->flush();
    }

    /**
     * Lists workspaces available to the account, with its personal workspace first.
     *
     * @return list<WorkspaceListItem>
     */
    public function listForMember(int $userId): array
    {
        return $this->entityManager->createQuery(<<<'DQL'
            SELECT w.uuid, u.username AS ownerUsername,
                CASE
                    WHEN w.ownerUserId = m.userId THEN 'owner'
                    WHEN m.role = 'editor' THEN 'editor'
                    ELSE 'viewer'
                END AS role,
                CASE WHEN w.ownerUserId = m.userId THEN 1 ELSE 0 END AS HIDDEN ownerFirst
            FROM App\Workspace\Domain\Entity\WorkspaceMember m
            JOIN App\Workspace\Domain\Entity\Workspace w ON w.uuid = m.workspaceUuid
            JOIN App\Auth\Domain\Entity\User u ON u.id = w.ownerUserId
            WHERE m.userId = :userId
            ORDER BY ownerFirst DESC, u.username, w.uuid
            DQL)
            ->setParameter('userId', $userId)
            ->getResult();
    }

    /**
     * Returns the members of a workspace that the caller owns.
     *
     * @return list<WorkspaceMemberListItem>|null
     */
    public function listMembersForOwner(
        int $ownerId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $username = null,
    ): ?array {
        $dql = <<<'DQL'
            SELECT u.username,
                CASE
                    WHEN w.ownerUserId = m.userId THEN 'owner'
                    WHEN m.role = 'editor' THEN 'editor'
                    ELSE 'viewer'
                END AS role,
                CASE WHEN w.ownerUserId = m.userId THEN 1 ELSE 0 END AS HIDDEN ownerFirst
            FROM App\Workspace\Domain\Entity\WorkspaceMember m
            JOIN App\Workspace\Domain\Entity\Workspace w ON w.uuid = m.workspaceUuid
            JOIN App\Auth\Domain\Entity\User u ON u.id = m.userId
            WHERE w.uuid = :workspace AND w.ownerUserId = :owner
            DQL;

        $filter = $username === null ? '' : ' AND u.username = :username';
        $query = $this->entityManager->createQuery($dql . $filter . ' ORDER BY ownerFirst DESC, u.username, u.id')
            ->setParameter('workspace', $workspaceUuid)
            ->setParameter('owner', $ownerId)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if ($username !== null) {
            $query->setParameter('username', $username);
        }

        $members = $query->getResult();

        if ($members !== []) {
            return $members;
        }

        $workspace = $this->entityManager->find(Workspace::class, $workspaceUuid);

        return $workspace !== null && $workspace->isOwnedBy($ownerId) ? [] : null;
    }
}
