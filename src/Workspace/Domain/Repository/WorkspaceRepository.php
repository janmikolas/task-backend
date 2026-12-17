<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Repository;

/**
 * Persists workspaces and their initial memberships.
 */
interface WorkspaceRepository
{
    /**
     * Stores a workspace and enrolls its owner as a member.
     */
    public function addPersonal(string $uuid, int $ownerUserId): void;
}
