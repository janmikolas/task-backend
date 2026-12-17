<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Workspace\Application\Command\RemoveWorkspaceMemberCommand;
use App\Workspace\Application\Port\WorkspaceMembershipStore;
use App\Workspace\Application\WorkspaceMembershipTransaction;

/** Revokes a regular member's workspace access. */
final readonly class RemoveWorkspaceMemberHandler
{
    /** Receives the port and transaction used to remove a locked membership. */
    public function __construct(
        private WorkspaceMembershipStore $members,
        private WorkspaceMembershipTransaction $transaction,
    ) {
    }

    /** Removes the existing membership after checking ownership. */
    public function __invoke(RemoveWorkspaceMemberCommand $command): bool
    {
        return $this->transaction->forRegularMember(
            $command->ownerId,
            $command->workspaceUuid,
            $command->username,
            $this->members->remove(...),
        );
    }
}
