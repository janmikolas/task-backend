<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use Closure;

/**
 * Commits or rolls back the writes of an application operation together.
 */
interface Transaction
{
    /**
     * Runs writes in a transaction, within the caller's transaction if one is active.
     *
     * @param Closure(): void $operation
     */
    public function run(Closure $operation): void;
}
