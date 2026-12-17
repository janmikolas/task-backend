<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Application\Port\Transaction;
use Closure;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Runs application writes using Doctrine's transaction handling.
 */
final readonly class DoctrineTransaction implements Transaction
{
    /**
     * Receives the entity manager shared by the writes.
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Flushes writes on success and rolls them back on failure.
     *
     * @param Closure(): void $operation
     */
    public function run(Closure $operation): void
    {
        $this->entityManager->wrapInTransaction($operation);
    }
}
