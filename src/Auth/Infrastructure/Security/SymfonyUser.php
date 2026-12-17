<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use App\Auth\Domain\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Adapts an account to the Symfony Security user contracts. */
#[Exclude]
final readonly class SymfonyUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /** Wraps the account associated with this authentication. */
    public function __construct(public User $account)
    {
    }

    /** Returns the username used in authentication tokens. */
    public function getUserIdentifier(): string
    {
        return $this->account->getUserIdentifier();
    }

    /**
     * Grants access to the authenticated API.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    /** Returns the stored hash for password verification. */
    public function getPassword(): string
    {
        return $this->account->getPassword();
    }
}
