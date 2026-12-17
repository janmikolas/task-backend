<?php

declare(strict_types=1);

namespace App\Workspace\Application;

use App\Workspace\Application\Port\WorkspaceMembershipStore;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use Closure;

/** Locks the workspace and checks membership permissions before applying a change. */
final readonly class WorkspaceMembershipTransaction
{
    /** Receives the port that serializes membership changes and stores their results. */
    public function __construct(private WorkspaceMembershipStore $members)
    {
    }

    /**
     * Runs the change for a registered account after locking the caller's workspace.
     *
     * @param Closure(int, Workspace): bool $change
     */
    public function forRegisteredAccount(int $ownerId, string $workspaceUuid, string $username, Closure $change): bool
    {
        return $this->members->transaction(function () use ($ownerId, $workspaceUuid, $username, $change): bool {
            $workspace = $this->members->lockWorkspace($workspaceUuid);

            if ($workspace === null || !$workspace->isOwnedBy($ownerId)) {
                return false;
            }

            $userId = $this->members->findUserId($username);

            if ($userId === null) {
                return false;
            }

            return $change($userId, $workspace);
        });
    }

    /**
     * Locks and changes a non-owner membership in one transaction.
     *
     * @param Closure(WorkspaceMember): void $change
     */
    public function forRegularMember(int $ownerId, string $workspaceUuid, string $username, Closure $change): bool
    {
        return $this->forRegisteredAccount(
            $ownerId,
            $workspaceUuid,
            $username,
            function (int $userId, Workspace $workspace) use ($workspaceUuid, $change): bool {
                if ($workspace->isOwnedBy($userId)) {
                    return false;
                }

                $member = $this->members->lockMember($workspaceUuid, $userId);

                if ($member === null) {
                    return false;
                }

                $change($member);

                return true;
            },
        );
    }
}
