<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Repository;

/**
 * Persists workspaces and reads workspace listings.
 *
 * @phpstan-type WorkspaceListItem array{uuid: string, ownerUsername: string, role: 'owner'|'viewer'|'editor'}
 * @phpstan-type WorkspaceMemberListItem array{username: string, role: 'owner'|'viewer'|'editor'}
 */
interface WorkspaceRepository
{
    /**
     * Stores a workspace and initializes its task series.
     */
    public function addPersonal(string $uuid, int $ownerUserId, string $prefix, int $digitCount): void;

    /**
     * Lists workspaces available to the account, with its personal workspace first.
     *
     * @return list<WorkspaceListItem>
     */
    public function listForMember(int $userId): array;

    /**
     * Returns the members of a workspace that the caller owns.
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
