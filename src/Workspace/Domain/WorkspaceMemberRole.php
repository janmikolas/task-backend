<?php

declare(strict_types=1);

namespace App\Workspace\Domain;

/**
 * Lists the roles a workspace owner can assign to other members.
 */
enum WorkspaceMemberRole: string
{
    case Viewer = 'viewer';
    case Editor = 'editor';
}
