<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Workspace\Application\Dto\WorkspaceListItem;
use App\Workspace\Application\Dto\WorkspaceMemberListItem;
use App\Workspace\Presentation\Http\Response\WorkspaceResponse;
use PHPUnit\Framework\TestCase;

/** Covers the fields exposed by the workspace and member response mappers. */
final class WorkspaceResponseTest extends TestCase
{
    /** Exposes the workspace identity, owner name, and requesting account's role. */
    public function testRendersWorkspaceFields(): void
    {
        $uuid = 'aaaaaaaa-0000-4000-8000-000000000001';
        $workspace = new WorkspaceListItem($uuid, 'workspace-owner', 'viewer');

        self::assertSame([
            'uuid' => $uuid,
            'ownerUsername' => 'workspace-owner',
            'role' => 'viewer',
        ], WorkspaceResponse::fromWorkspace($workspace));
    }

    /** Exposes the username and effective role of a listed member. */
    public function testRendersWorkspaceMemberFields(): void
    {
        $member = new WorkspaceMemberListItem('workspace-member', 'editor');

        self::assertSame([
            'username' => 'workspace-member',
            'role' => 'editor',
        ], WorkspaceResponse::fromMember($member));
    }
}
