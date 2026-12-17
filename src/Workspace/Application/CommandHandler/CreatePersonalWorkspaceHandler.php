<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Shared\Application\Port\Transaction;
use App\Shared\Domain\ValueObject\Uuid;
use App\Task\Application\Command\CreateDefaultTaskSeriesCommand;
use App\Task\Application\CommandHandler\CreateDefaultTaskSeriesWithinTransactionHandler;
use App\Workspace\Application\Command\CreatePersonalWorkspaceCommand;
use App\Workspace\Domain\Repository\WorkspaceRepository;

/**
 * Provisions a new account's personal workspace and task series.
 */
final readonly class CreatePersonalWorkspaceHandler
{
    /**
     * Receives the collaborators that provision the workspace in a single transaction.
     */
    public function __construct(
        private WorkspaceRepository $workspaces,
        private CreateDefaultTaskSeriesWithinTransactionHandler $createDefaultSeries,
        private Transaction $transaction,
    ) {
    }

    /**
     * Creates the owner's workspace with the configured task series.
     */
    public function __invoke(CreatePersonalWorkspaceCommand $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $workspaceUuid = Uuid::generate();
            $this->workspaces->addPersonal($workspaceUuid, $command->ownerUserId);
            ($this->createDefaultSeries)(new CreateDefaultTaskSeriesCommand($workspaceUuid));
        });
    }
}
