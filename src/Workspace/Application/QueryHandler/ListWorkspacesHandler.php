<?php

declare(strict_types=1);

namespace App\Workspace\Application\QueryHandler;

use App\Workspace\Domain\Repository\WorkspaceRepository;

/**
 * Lists workspaces available to the current account.
 *
 * @phpstan-import-type WorkspaceListItem from WorkspaceRepository
 */
final readonly class ListWorkspacesHandler
{
    /** Receives the workspace listing repository. */
    public function __construct(private WorkspaceRepository $workspaces)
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
