<?php

declare(strict_types=1);

namespace App\Workspace\Application\Command;

use App\Workspace\Domain\WorkspaceMemberRole;

/** Requests a new role for an existing member. */
final readonly class ChangeWorkspaceMemberRoleCommand
{
    /** Identifies the owner, workspace, member, and requested role. */
    public function __construct(
        public int $ownerId,
        public string $workspaceUuid,
        public string $username,
        public WorkspaceMemberRole $role,
    ) {
    }
}
