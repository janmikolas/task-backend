<?php

declare(strict_types=1);

namespace App\Workspace\Domain\Entity;

/**
 * A workspace owned by a registered account.
 */
final readonly class Workspace
{
    /**
     * Creates a workspace with its assigned identifier and owner.
     */
    public function __construct(
        private string $uuid,
        private int $ownerUserId,
    ) {
    }

    /**
     * Checks whether the account owns the workspace.
     */
    public function isOwnedBy(int $userId): bool
    {
        return $this->ownerUserId === $userId;
    }
}
