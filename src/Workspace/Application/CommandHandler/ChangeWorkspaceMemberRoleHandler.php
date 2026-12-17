<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Workspace\Application\Command\ChangeWorkspaceMemberRoleCommand;
use App\Workspace\Application\WorkspaceMembershipTransaction;
use App\Workspace\Domain\Entity\WorkspaceMember;

/** Replaces the role of an existing regular member. */
final readonly class ChangeWorkspaceMemberRoleHandler
{
    /** Receives the transaction that guards and locks the membership. */
    public function __construct(private WorkspaceMembershipTransaction $transaction)
    {
    }

    /** Writes the new role while holding the membership lock. */
    public function __invoke(ChangeWorkspaceMemberRoleCommand $command): bool
    {
        return $this->transaction->forRegularMember(
            $command->ownerId,
            $command->workspaceUuid,
            $command->username,
            static function (WorkspaceMember $member) use ($command): void {
                $member->changeRole($command->role);
            },
        );
    }
}
