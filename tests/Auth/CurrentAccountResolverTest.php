<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Domain\Entity\User;
use App\Auth\Infrastructure\Security\CurrentAccountResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\InMemoryUser;

/** Covers the resolver's authentication guard independently of the HTTP firewall. */
final class CurrentAccountResolverTest extends TestCase
{
    /** Denies access if the token storage does not contain an application account. */
    #[DataProvider('tokensWithoutAccount')]
    public function testRequiresAnAuthenticatedAccount(?TokenInterface $token): void
    {
        $storage = new TokenStorage();
        $storage->setToken($token);
        $resolver = new CurrentAccountResolver($storage);
        $argument = new ArgumentMetadata('account', User::class, false, false, null);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('The request does not have an authenticated account.');

        $resolver->resolve(Request::create('/api/auth/me'), $argument);
    }

    /**
     * Supplies an absent token and one carrying a different kind of security user.
     *
     * @return iterable<string, array{TokenInterface|null}>
     */
    public static function tokensWithoutAccount(): iterable
    {
        yield 'no token' => [null];
        yield 'unsupported security user' => [
            new UsernamePasswordToken(new InMemoryUser('external-account', null), 'test'),
        ];
    }
}
