<?php

declare(strict_types=1);

namespace App\Workspace\Application\Dto;

/** Describes a workspace and the requesting account's role in it. */
final readonly class WorkspaceListItem
{
    /**
     * Captures the fields needed to list the account's workspaces.
     *
     * @param 'owner'|'viewer'|'editor' $role
     */
    public function __construct(
        public string $uuid,
        public string $ownerUsername,
        public string $role,
    ) {
    }
}
