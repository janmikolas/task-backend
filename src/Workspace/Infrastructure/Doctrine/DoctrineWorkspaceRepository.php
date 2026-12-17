<?php

declare(strict_types=1);

namespace App\Workspace\Infrastructure\Doctrine;

use App\Auth\Domain\Entity\User;
use App\Task\Domain\Entity\TaskSeries;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use App\Workspace\Domain\WorkspaceMemberRole;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Persists workspaces, task series, and membership in PostgreSQL.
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
     * @return list<array{uuid: string, ownerUsername: string, role: 'owner'|'viewer'|'editor'}>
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
     * @return list<array{username: string, role: 'owner'|'viewer'|'editor'}>|null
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

    /**
     * Adds the member if the account exists and the caller owns the workspace.
     */
    public function addMemberForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $username,
        WorkspaceMemberRole $role,
    ): bool {
        return $this->entityManager->wrapInTransaction(
            function () use ($ownerId, $workspaceUuid, $username, $role): bool {
                if (!$this->lockOwnedWorkspace($workspaceUuid, $ownerId)) {
                    return false;
                }

                $user = $this->entityManager->getRepository(User::class)->findOneBy([
                    'username' => $username,
                ]);

                if ($user === null) {
                    return false;
                }

                $userId = $user->persistedId();

                if ($this->lockMember($workspaceUuid, $userId) === null) {
                    $this->entityManager->persist(new WorkspaceMember($workspaceUuid, $userId, $role));
                }

                return true;
            },
        );
    }

    /**
     * Updates an existing member's role while preserving the workspace owner's permissions.
     */
    public function updateMemberRoleForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $username,
        WorkspaceMemberRole $role,
    ): bool {
        return $this->entityManager->wrapInTransaction(
            function () use ($ownerId, $workspaceUuid, $username, $role): bool {
                $member = $this->lockRegularMember($ownerId, $workspaceUuid, $username);

                if ($member === null) {
                    return false;
                }

                $member->changeRole($role);

                return true;
            },
        );
    }

    /**
     * Removes a regular member and preserves the workspace owner's membership.
     */
    public function removeMemberForOwner(int $ownerId, string $workspaceUuid, string $username): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($ownerId, $workspaceUuid, $username): bool {
            $member = $this->lockRegularMember($ownerId, $workspaceUuid, $username);

            if ($member === null) {
                return false;
            }

            $this->entityManager->remove($member);

            return true;
        });
    }

    /**
     * Serializes membership writes in the workspace and verifies ownership.
     */
    private function lockOwnedWorkspace(string $workspaceUuid, int $ownerId): bool
    {
        $workspace = $this->entityManager->find(Workspace::class, $workspaceUuid, LockMode::PESSIMISTIC_WRITE);

        return $workspace !== null && $workspace->isOwnedBy($ownerId);
    }

    /**
     * Locks a non-owner membership after locking the workspace.
     */
    private function lockRegularMember(int $ownerId, string $workspaceUuid, string $username): ?WorkspaceMember
    {
        if (!$this->lockOwnedWorkspace($workspaceUuid, $ownerId)) {
            return null;
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'username' => $username,
        ]);
        $userId = $user?->persistedId();

        return $userId === null || $userId === $ownerId ? null : $this->lockMember($workspaceUuid, $userId);
    }

    /**
     * Obtains the membership's latest role under a write lock.
     */
    private function lockMember(string $workspaceUuid, int $userId): ?WorkspaceMember
    {
        return $this->entityManager->find(WorkspaceMember::class, [
            'workspaceUuid' => $workspaceUuid,
            'userId' => $userId,
        ], LockMode::PESSIMISTIC_WRITE);
    }
}
