<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Entity;

use App\Workspace\Domain\WorkspaceMemberRole;

/**
 * An account's membership in a workspace.
 */
final class WorkspaceMember
{
    /**
     * Enrolls the account with the chosen role.
     */
    public function __construct(
        private readonly string $workspaceUuid,
        private readonly int $userId,
        private WorkspaceMemberRole $role = WorkspaceMemberRole::Viewer,
    ) {
    }

    /** Checks whether the membership covers the account in the given workspace. */
    public function belongsTo(string $workspaceUuid, int $userId): bool
    {
        return $this->userId === $userId && strcasecmp($this->workspaceUuid, $workspaceUuid) === 0;
    }

    /**
     * Returns the role assigned to the membership.
     */
    public function role(): WorkspaceMemberRole
    {
        return $this->role;
    }

    /**
     * Replaces the role assigned to the membership.
     */
    public function changeRole(WorkspaceMemberRole $role): void
    {
        $this->role = $role;
    }
}
