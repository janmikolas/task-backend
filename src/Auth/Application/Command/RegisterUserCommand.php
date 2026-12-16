<?php

declare(strict_types=1);

namespace App\Auth\Application\Command;

use SensitiveParameter;

/**
 * Carries the credentials for account registration.
 */
final readonly class RegisterUserCommand
{
    /**
     * Captures the requested username and plain-text password.
     */
    public function __construct(
        public string $username,
        #[SensitiveParameter]
        public string $password,
    ) {
    }
}
