<?php

declare(strict_types=1);

namespace App\Workspace\Application\Port;

use App\Workspace\Application\Dto\WorkspaceListItem;
use App\Workspace\Application\Dto\WorkspaceMemberListItem;

/** Reads the projections used by workspace and member listings. */
interface WorkspaceReader
{
    /**
     * Lists workspaces available to the account, with its personal workspace first.
     *
     * @return list<WorkspaceListItem>
     */
    public function listForMember(int $userId): array;

    /**
     * Lists members for an owner, or returns null if the workspace is inaccessible.
     *
     * @return list<WorkspaceMemberListItem>|null
     */
    public function listMembersForOwner(
        int $ownerId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $username = null,
    ): ?array;
}
