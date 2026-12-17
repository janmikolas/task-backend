<?php

declare(strict_types=1);

namespace App\Workspace\Application\Command;

/** Requests revocation of a member's workspace access. */
final readonly class RemoveWorkspaceMemberCommand
{
    /** Identifies the owner, workspace, and member to remove. */
    public function __construct(
        public int $ownerId,
        public string $workspaceUuid,
        public string $username,
    ) {
    }
}
