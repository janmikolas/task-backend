<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Workspace\Domain\Entity\Workspace;
use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Domain\WorkspaceMemberRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Covers authorization based on ownership and the actor's current membership. */
final class WorkspaceTaskWritePolicyTest extends TestCase
{
    private const string WORKSPACE_UUID = 'aaaaaaaa-0000-4000-8000-000000000001';

    private const string OTHER_WORKSPACE_UUID = 'aaaaaaaa-0000-4000-8000-000000000002';

    private const int OWNER_ID = 1;

    private const int MEMBER_ID = 2;

    /** Checks whether the account can write tasks using the supplied membership. */
    #[DataProvider('memberships')]
    public function testAllowsTaskWrites(int $userId, ?WorkspaceMember $membership, bool $allowed): void
    {
        $workspace = new Workspace(self::WORKSPACE_UUID, self::OWNER_ID);

        self::assertSame($allowed, $workspace->allowsTaskWrites($userId, $membership));
    }

    /**
     * Supplies matching, absent, and unrelated memberships.
     *
     * @return iterable<string, array{int, WorkspaceMember|null, bool}>
     */
    public static function memberships(): iterable
    {
        yield 'enrolled owner with viewer role' => [
            self::OWNER_ID,
            new WorkspaceMember(self::WORKSPACE_UUID, self::OWNER_ID),
            true,
        ];

        yield 'editor with uppercase workspace UUID' => [
            self::MEMBER_ID,
            new WorkspaceMember(strtoupper(self::WORKSPACE_UUID), self::MEMBER_ID, WorkspaceMemberRole::Editor),
            true,
        ];

        yield 'viewer' => [
            self::MEMBER_ID,
            new WorkspaceMember(self::WORKSPACE_UUID, self::MEMBER_ID),
            false,
        ];

        yield 'owner lacking membership' => [
            self::OWNER_ID,
            null,
            false,
        ];

        yield 'editor of another workspace' => [
            self::MEMBER_ID,
            new WorkspaceMember(self::OTHER_WORKSPACE_UUID, self::MEMBER_ID, WorkspaceMemberRole::Editor),
            false,
        ];

        yield 'membership belongs to another account' => [
            self::OWNER_ID,
            new WorkspaceMember(self::WORKSPACE_UUID, self::MEMBER_ID, WorkspaceMemberRole::Editor),
            false,
        ];
    }
}
