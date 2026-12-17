<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use App\Auth\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Loads accounts for password and JWT authentication.
 *
 * @implements UserProviderInterface<SymfonyUser>
 */
final readonly class SymfonyUserProvider implements UserProviderInterface
{
    /** Receives the entity manager used to load persisted accounts. */
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** Looks up the account identified by its username. */
    public function loadUserByIdentifier(string $identifier): SymfonyUser
    {
        $account = $this->entityManager->getRepository(User::class)->findOneBy([
            'username' => $identifier,
        ]);

        return $this->requireAccount($account, $identifier);
    }

    /** Reloads the authenticated account by its database identifier. */
    public function refreshUser(UserInterface $user): SymfonyUser
    {
        if (!$user instanceof SymfonyUser) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $account = $this->entityManager->find(User::class, $user->account->persistedId());

        return $this->requireAccount($account, $user->getUserIdentifier());
    }

    /** Declares which security user this provider can refresh. */
    public function supportsClass(string $class): bool
    {
        return $class === SymfonyUser::class;
    }

    /** Wraps the account or reports to Symfony that the lookup failed. */
    private function requireAccount(?User $account, string $identifier): SymfonyUser
    {
        if ($account === null) {
            $exception = new UserNotFoundException();
            $exception->setUserIdentifier($identifier);

            throw $exception;
        }

        return new SymfonyUser($account);
    }
}
