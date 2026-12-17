<?php

declare(strict_types=1);

namespace App\Workspace\Application\Port;

use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Closure;

/** Supplies the transaction, locks, and storage used by membership changes. */
interface WorkspaceMembershipStore
{
    /**
     * Runs a membership change in a transaction and persists it atomically.
     *
     * @param Closure(): bool $change
     */
    public function transaction(Closure $change): bool;

    /** Serializes membership writes to this workspace until the transaction ends. */
    public function lockWorkspace(string $workspaceUuid): ?Workspace;

    /** Resolves a registered account ID using its exact username. */
    public function findUserId(string $username): ?int;

    /** Obtains the current membership under a write lock. */
    public function lockMember(string $workspaceUuid, int $userId): ?WorkspaceMember;

    /** Stores a new membership. */
    public function add(WorkspaceMember $member): void;

    /** Deletes the selected membership. */
    public function remove(WorkspaceMember $member): void;
}
