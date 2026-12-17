<?php

declare(strict_types=1);

namespace App\Workspace\Application\QueryHandler;

use App\Workspace\Application\Dto\WorkspaceListItem;
use App\Workspace\Application\Port\WorkspaceReader;

/**
 * Lists workspaces available to the current account.
 */
final readonly class ListWorkspacesHandler
{
    /** Receives the workspace listing reader. */
    public function __construct(private WorkspaceReader $workspaces)
    {
    }

    /**
     * Returns the account's workspace memberships with its personal workspace first.
     *
     * @return list<WorkspaceListItem>
     */
    public function __invoke(int $userId): array
    {
        return $this->workspaces->listForMember($userId);
    }
}
