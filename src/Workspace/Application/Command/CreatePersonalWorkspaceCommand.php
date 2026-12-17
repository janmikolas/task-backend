<?php

declare(strict_types=1);

namespace App\Workspace\Application\Command;

/** Requests a personal workspace for a persisted account. */
final readonly class CreatePersonalWorkspaceCommand
{
    /** Identifies the account that will own the workspace. */
    public function __construct(public int $ownerUserId)
    {
    }
}
