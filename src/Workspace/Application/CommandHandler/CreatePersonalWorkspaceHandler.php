<?php

declare(strict_types=1);

namespace App\Workspace\Application\CommandHandler;

use App\Shared\Domain\ValueObject\Uuid;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use InvalidArgumentException;

/**
 * Provisions a new account's personal workspace and task series.
 */
final readonly class CreatePersonalWorkspaceHandler
{
    /**
     * Receives the workspace repository and task series defaults.
     */
    public function __construct(
        private WorkspaceRepository $workspaces,
        private string $prefix,
        private int $digitCount,
    ) {
        if (trim($prefix) === '' || $digitCount < 1) {
            throw new InvalidArgumentException('Task keys require a prefix and a positive digit count.');
        }
    }

    /**
     * Creates the owner's workspace with the configured task series.
     */
    public function __invoke(int $ownerUserId): void
    {
        $this->workspaces->addPersonal(Uuid::generate(), $ownerUserId, $this->prefix, $this->digitCount);
    }
}
