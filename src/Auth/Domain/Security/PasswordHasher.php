<?php

declare(strict_types=1);

namespace App\Auth\Domain\Security;

use App\Auth\Domain\Entity\User;
use SensitiveParameter;

/**
 * Defines the hashing operation used to set a new account password.
 */
interface PasswordHasher
{
    /**
     * Returns a hash suitable for authenticating the given account.
     */
    public function hash(
        User $user,
        #[SensitiveParameter]
        string $password,
    ): string;
}
