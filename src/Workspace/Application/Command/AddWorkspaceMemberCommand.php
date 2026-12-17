<?php

declare(strict_types=1);

namespace App\Workspace\Application\Command;

use App\Workspace\Domain\WorkspaceMemberRole;

/** Requests membership for a registered account. */
final readonly class AddWorkspaceMemberCommand
{
    /** Identifies the owner, workspace, and account to enroll. */
    public function __construct(
        public int $ownerId,
        public string $workspaceUuid,
        public string $username,
        public WorkspaceMemberRole $role = WorkspaceMemberRole::Viewer,
    ) {
    }
}
