<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Workspace\Application\Command\AddWorkspaceMemberCommand;
use App\Workspace\Application\Port\WorkspaceMembershipStore;
use App\Workspace\Application\WorkspaceMembershipTransaction;
use App\Workspace\Domain\Entity\WorkspaceMember;

/** Enrolls a registered account in a workspace owned by the caller. */
final readonly class AddWorkspaceMemberHandler
{
    /** Receives the port and transaction used to lock and add memberships. */
    public function __construct(
        private WorkspaceMembershipStore $members,
        private WorkspaceMembershipTransaction $transaction,
    ) {
    }

    /** Adds the member or preserves their existing membership. */
    public function __invoke(AddWorkspaceMemberCommand $command): bool
    {
        return $this->transaction->forRegisteredAccount(
            $command->ownerId,
            $command->workspaceUuid,
            $command->username,
            function (int $userId) use ($command): bool {
                if ($this->members->lockMember($command->workspaceUuid, $userId) === null) {
                    $this->members->add(new WorkspaceMember($command->workspaceUuid, $userId, $command->role));
                }

                return true;
            },
        );
    }
}
