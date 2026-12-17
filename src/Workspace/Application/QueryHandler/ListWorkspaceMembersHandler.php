<?php

declare(strict_types=1);

namespace App\Workspace\Application\QueryHandler;

use App\Workspace\Domain\Repository\WorkspaceRepository;

/**
 * Lists a page of members of a workspace owned by the account.
 *
 * @phpstan-import-type WorkspaceMemberListItem from WorkspaceRepository
 */
final readonly class ListWorkspaceMembersHandler
{
    /** Receives the member listing repository. */
    public function __construct(private WorkspaceRepository $workspaces)
    {
    }

    /**
     * Loads one extra record to tell whether another page exists.
     *
     * @return array{members: list<WorkspaceMemberListItem>, hasMore: bool}|null
     */
    public function __invoke(
        int $ownerId,
        string $workspaceUuid,
        int $offset,
        int $limit,
        ?string $username = null,
    ): ?array {
        $members = $this->workspaces->listMembersForOwner($ownerId, $workspaceUuid, $offset, $limit + 1, $username);

        if ($members === null) {
            return null;
        }

        return [
            'members' => array_slice($members, 0, $limit),
            'hasMore' => count($members) > $limit,
        ];
    }
}
