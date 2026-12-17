<?php

declare(strict_types=1);

namespace App\Workspace\Presentation\Http\Response;

use App\Workspace\Application\Dto\WorkspaceListItem;
use App\Workspace\Application\Dto\WorkspaceMemberListItem;

/** Maps workspace and member listings to the public API fields. */
final class WorkspaceResponse
{
    /**
     * Returns the public fields of a listed workspace.
     *
     * @return array{uuid: string, ownerUsername: string, role: string}
     */
    public static function fromWorkspace(WorkspaceListItem $workspace): array
    {
        return [
            'uuid' => $workspace->uuid,
            'ownerUsername' => $workspace->ownerUsername,
            'role' => $workspace->role,
        ];
    }

    /**
     * Returns the public fields of a listed workspace member.
     *
     * @return array{username: string, role: string}
     */
    public static function fromMember(WorkspaceMemberListItem $member): array
    {
        return [
            'username' => $member->username,
            'role' => $member->role,
        ];
    }
}
