<?php

declare(strict_types=1);

namespace App\Auth\Domain\Persistence;

use Closure;

/**
 * Commits or rolls back all writes for an account registration together.
 */
interface RegistrationTransaction
{
    /**
     * Runs the registration writes in a single transaction.
     *
     * @param Closure(): void $register
     */
    public function run(Closure $register): void;
}
