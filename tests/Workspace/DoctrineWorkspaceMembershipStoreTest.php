<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Workspace\Domain\Entity\WorkspaceMember;
use App\Workspace\Infrastructure\Doctrine\DoctrineWorkspaceMembershipStore;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/** Verifies how the membership store delegates writes within its transaction. */
final class DoctrineWorkspaceMembershipStoreTest extends TestCase
{
    /** Schedules removal of the given membership for the transaction to flush. */
    public function testSchedulesRemovalWithoutFlushing(): void
    {
        $member = new WorkspaceMember('aaaaaaaa-0000-4000-8000-000000000001', 2);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('remove')->with(self::identicalTo($member));
        $entityManager->expects(self::never())->method('flush');
        $store = new DoctrineWorkspaceMembershipStore($entityManager);

        $store->remove($member);
    }
}
