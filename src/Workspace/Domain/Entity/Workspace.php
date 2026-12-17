<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Entity;

use App\Workspace\Domain\WorkspaceMemberRole;

/**
 * A workspace owned by a registered account.
 */
final readonly class Workspace
{
    /**
     * Creates a workspace with its assigned identifier and owner.
     */
    public function __construct(
        private string $uuid,
        private int $ownerUserId,
    ) {
    }

    /**
     * Checks whether the account owns the workspace.
     */
    public function isOwnedBy(int $userId): bool
    {
        return $this->ownerUserId === $userId;
    }

    /** Allows task writes by enrolled owners and editors of this workspace. */
    public function allowsTaskWrites(int $userId, ?WorkspaceMember $membership): bool
    {
        return $membership !== null
            && $membership->belongsTo($this->uuid, $userId)
            && ($this->isOwnedBy($userId) || $membership->role() === WorkspaceMemberRole::Editor);
    }
}
