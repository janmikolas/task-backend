<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Doctrine;

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Exception\UsernameAlreadyTaken;
use App\Auth\Domain\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Persists user accounts with Doctrine.
 */
final readonly class DoctrineUserRepository implements UserRepository
{
    /**
     * Receives the Doctrine entity manager.
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Inserts an account and translates a duplicate username into a domain exception.
     */
    public function add(User $user): void
    {
        try {
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new UsernameAlreadyTaken('Username is already taken.', previous: $exception);
        }
    }
}
