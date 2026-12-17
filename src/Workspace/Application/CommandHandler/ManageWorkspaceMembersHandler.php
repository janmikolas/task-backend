<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Workspace\Application\Port\WorkspaceMembershipStore;
use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Domain\WorkspaceMemberRole;
use Closure;

/** Applies an owner's membership changes while preserving their own access. */
final readonly class ManageWorkspaceMembersHandler
{
    /** Receives the port that serializes membership changes and stores their results. */
    public function __construct(private WorkspaceMembershipStore $members)
    {
    }

    /** Enrolls a registered account and preserves any existing membership. */
    public function add(int $ownerId, string $workspaceUuid, string $username, WorkspaceMemberRole $role): bool
    {
        return $this->members->transaction(function () use ($ownerId, $workspaceUuid, $username, $role): bool {
            if ($this->lockOwnedWorkspace($ownerId, $workspaceUuid) === null) {
                return false;
            }

            $userId = $this->members->findUserId($username);

            if ($userId === null) {
                return false;
            }

            if ($this->members->lockMember($workspaceUuid, $userId) === null) {
                $this->members->add(new WorkspaceMember($workspaceUuid, $userId, $role));
            }

            return true;
        });
    }

    /** Replaces a regular member's role. */
    public function changeRole(int $ownerId, string $workspaceUuid, string $username, WorkspaceMemberRole $role): bool
    {
        return $this->changeRegularMember(
            $ownerId,
            $workspaceUuid,
            $username,
            static function (WorkspaceMember $member) use ($role): void {
                $member->changeRole($role);
            },
        );
    }

    /** Revokes a regular member's access. */
    public function remove(int $ownerId, string $workspaceUuid, string $username): bool
    {
        return $this->changeRegularMember($ownerId, $workspaceUuid, $username, $this->members->remove(...));
    }

    /**
     * Locks and changes a non-owner membership in one transaction.
     *
     * @param Closure(WorkspaceMember): void $change
     */
    private function changeRegularMember(int $ownerId, string $workspaceUuid, string $username, Closure $change): bool
    {
        return $this->members->transaction(function () use ($ownerId, $workspaceUuid, $username, $change): bool {
            $workspace = $this->lockOwnedWorkspace($ownerId, $workspaceUuid);

            if ($workspace === null) {
                return false;
            }

            $userId = $this->members->findUserId($username);

            if ($userId === null || $workspace->isOwnedBy($userId)) {
                return false;
            }

            $member = $this->members->lockMember($workspaceUuid, $userId);

            if ($member === null) {
                return false;
            }

            $change($member);

            return true;
        });
    }

    /** Takes the workspace lock before verifying ownership or locking a membership. */
    private function lockOwnedWorkspace(int $ownerId, string $workspaceUuid): ?Workspace
    {
        $workspace = $this->members->lockWorkspace($workspaceUuid);

        return $workspace !== null && $workspace->isOwnedBy($ownerId) ? $workspace : null;
    }
}
