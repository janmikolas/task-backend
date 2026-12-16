<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Doctrine;

use App\Auth\Domain\Persistence\RegistrationTransaction;
use Closure;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Uses Doctrine's transaction for the account and workspace writes.
 */
final readonly class DoctrineRegistrationTransaction implements RegistrationTransaction
{
    /**
     * Receives the entity manager used to persist new accounts.
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Runs account registration in Doctrine's transaction.
     *
     * @param Closure(): void $register
     */
    public function run(Closure $register): void
    {
        $this->entityManager->wrapInTransaction($register);
    }
}
