<?php

declare(strict_types=1);

namespace App\Workspace\Infrastructure\Doctrine;

use App\Auth\Domain\Entity\User;
use App\Workspace\Application\Port\WorkspaceMembershipStore;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Closure;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Implements membership storage and PostgreSQL write locking. */
final readonly class DoctrineWorkspaceMembershipStore implements WorkspaceMembershipStore
{
    /** Uses one entity manager for transaction, lock, and persistence operations. */
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Flushes changes before committing the membership transaction.
     *
     * @param Closure(): bool $change
     */
    public function transaction(Closure $change): bool
    {
        return $this->entityManager->wrapInTransaction($change);
    }

    /** Locks the workspace before any associated membership. */
    public function lockWorkspace(string $workspaceUuid): ?Workspace
    {
        return $this->entityManager->find(Workspace::class, $workspaceUuid, LockMode::PESSIMISTIC_WRITE);
    }

    /** Finds the persisted identifier of an account with the given username. */
    public function findUserId(string $username): ?int
    {
        return $this->entityManager->getRepository(User::class)->findOneBy([
            'username' => $username,
        ])?->persistedId();
    }

    /** Locks the membership under its workspace and user identifiers. */
    public function lockMember(string $workspaceUuid, int $userId): ?WorkspaceMember
    {
        return $this->entityManager->find(WorkspaceMember::class, [
            'workspaceUuid' => $workspaceUuid,
            'userId' => $userId,
        ], LockMode::PESSIMISTIC_WRITE);
    }

    /** Persists the given membership in the active transaction. */
    public function add(WorkspaceMember $member): void
    {
        $this->entityManager->persist($member);
    }

    /** Removes the given membership in the active transaction. */
    public function remove(WorkspaceMember $member): void
    {
        $this->entityManager->remove($member);
    }
}
