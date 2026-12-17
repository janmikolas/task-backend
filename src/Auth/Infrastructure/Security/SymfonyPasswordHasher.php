<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Security\PasswordHasher;
use SensitiveParameter;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Uses Symfony's configured hasher to protect account passwords.
 */
final readonly class SymfonyPasswordHasher implements PasswordHasher
{
    /**
     * Receives Symfony's user password hasher.
     */
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /**
     * Hashes a plain-text password for the given user.
     */
    public function hash(
        User $user,
        #[SensitiveParameter]
        string $password,
    ): string {
        return $this->passwordHasher->hashPassword(new SymfonyUser($user), $password);
    }
}
