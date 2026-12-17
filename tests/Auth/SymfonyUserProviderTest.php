<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Domain\Entity\User;
use App\Auth\Infrastructure\Security\SymfonyUser;
use App\Auth\Infrastructure\Security\SymfonyUserProvider;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\InMemoryUser;

/** Covers the account refresh contract used by Symfony Security. */
final class SymfonyUserProviderTest extends TestCase
{
    /** Replaces the stale account with the instance loaded by its persisted ID. */
    public function testRefreshesAnAccountByPersistedId(): void
    {
        $stale = self::persistedAccount('test-account', 42);
        $reloaded = self::persistedAccount('test-account', 42);
        $entities = $this->createMock(EntityManagerInterface::class);
        $entities->expects(self::once())->method('find')->with(User::class, 42)->willReturn($reloaded);

        $refreshed = (new SymfonyUserProvider($entities))->refreshUser(new SymfonyUser($stale));

        self::assertSame($reloaded, $refreshed->account);
    }

    /** Rejects a different security user before querying the account store. */
    public function testRejectsAnUnsupportedUserWhenRefreshing(): void
    {
        $entities = $this->createMock(EntityManagerInterface::class);
        $entities->expects(self::never())->method('find');
        $provider = new SymfonyUserProvider($entities);

        $this->expectException(UnsupportedUserException::class);

        $provider->refreshUser(new InMemoryUser('external-account', null));
    }

    /** Supports only the security adapter for persisted application accounts. */
    public function testSupportsOnlyTheApplicationSecurityUser(): void
    {
        $provider = new SymfonyUserProvider(self::createStub(EntityManagerInterface::class));

        self::assertTrue($provider->supportsClass(SymfonyUser::class));
        self::assertFalse($provider->supportsClass(InMemoryUser::class));
    }

    /** Builds an account with the ID normally assigned by Doctrine. */
    private static function persistedAccount(string $username, int $id): User
    {
        $account = new User($username);
        new ReflectionProperty(User::class, 'id')->setValue($account, $id);

        return $account;
    }
}
