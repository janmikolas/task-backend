<?php

declare(strict_types=1);

namespace App\Auth\Application\CommandHandler;

use App\Auth\Application\Command\RegisterUserCommand;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Exception\InvalidRegistration;
use App\Auth\Domain\Repository\UserRepository;
use App\Auth\Domain\Security\PasswordHasher;
use App\Shared\Application\Port\Transaction;
use App\Workspace\Application\Command\CreatePersonalWorkspaceCommand;
use App\Workspace\Application\CommandHandler\CreatePersonalWorkspaceHandler;
use SensitiveParameter;

use function str_contains;

/**
 * Registers an account with its personal workspace.
 */
final readonly class RegisterUserHandler
{
    /**
     * Receives the services needed to register an account and provision its workspace.
     */
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwordHasher,
        private Transaction $transaction,
        private CreatePersonalWorkspaceHandler $createPersonalWorkspace,
    ) {
    }

    /**
     * Validates credentials and stores the account and personal workspace together.
     */
    public function __invoke(
        #[SensitiveParameter]
        RegisterUserCommand $command,
    ): User {
        $user = new User($command->username);
        $password = $command->password;

        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidRegistration('Use a password of 8 to 72 bytes without null characters.');
        }

        $user->setPasswordHash($this->passwordHasher->hash($user, $password));
        $this->transaction->run(function () use ($user): void {
            $this->users->add($user);
            ($this->createPersonalWorkspace)(new CreatePersonalWorkspaceCommand($user->persistedId()));
        });

        return $user;
    }
}
