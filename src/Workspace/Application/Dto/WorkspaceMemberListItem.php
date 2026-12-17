<?php

declare(strict_types=1);

namespace App\Workspace\Application\Dto;

/** Describes a member and their effective role in a workspace listing. */
final readonly class WorkspaceMemberListItem
{
    /**
     * Captures the member's public username and listed role.
     *
     * @param 'owner'|'viewer'|'editor' $role
     */
    public function __construct(public string $username, public string $role)
    {
    }
}
