<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Repository;

use App\Workspace\Domain\WorkspaceMemberRole;

/**
 * Persists workspaces and manages account membership.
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
     * @return list<array{uuid: string, ownerUsername: string, role: 'owner'|'viewer'|'editor'}>
     */
    public function listForMember(int $userId): array;

    /**
     * Returns the members of a workspace that the caller owns.
     *
     * @return list<array{username: string, role: 'owner'|'viewer'|'editor'}>|null
     */
    public function listMembersForOwner(
        int $ownerId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $username = null,
    ): ?array;

    /**
     * Enrolls a registered account in the owner's workspace.
     */
    public function addMemberForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $username,
        WorkspaceMemberRole $role,
    ): bool;

    /**
     * Changes the role of an existing member of the owner's workspace.
     */
    public function updateMemberRoleForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $username,
        WorkspaceMemberRole $role,
    ): bool;

    /**
     * Removes another account from the owner's workspace.
     */
    public function removeMemberForOwner(int $ownerId, string $workspaceUuid, string $username): bool;
}
