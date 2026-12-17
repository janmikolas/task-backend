<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Application\Command\RegisterUserCommand;
use App\Auth\Application\CommandHandler\RegisterUserHandler;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Persistence\RegistrationTransaction;
use App\Auth\Domain\Repository\UserRepository;
use App\Auth\Domain\Security\PasswordHasher;
use App\Auth\Presentation\Http\Controller\LogoutController;
use App\Auth\Presentation\Http\Response\UserResponse;
use App\Task\Application\Query\TaskQueries;
use App\Task\Domain\Repository\TaskRepository;
use App\Task\Presentation\Http\Controller\TaskController;
use App\Workspace\Application\CommandHandler\CreatePersonalWorkspaceHandler;
use App\Workspace\Application\QueryHandler\ListWorkspacesHandler;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use App\Workspace\Presentation\Http\Controller\ListWorkspacesController;
use Closure;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Checks the authentication and persistence contracts used by the API controllers.
 */
final class AuthenticationInvariantTest extends TestCase
{
    /**
     * Aborts registration before provisioning a workspace if the repository fails to assign an ID.
     */
    public function testRegistrationRequiresTheRepositoryToAssignAnIdentifier(): void
    {
        $workspaces = $this->createMock(WorkspaceRepository::class);
        $workspaces->expects(self::never())->method('addPersonal');
        $passwordHasher = self::createStub(PasswordHasher::class);
        $passwordHasher->method('hash')->willReturn('password-hash');
        $transaction = self::createStub(RegistrationTransaction::class);
        $transaction->method('run')->willReturnCallback(static function (Closure $register): void {
            $register();
        });
        $register = new RegisterUserHandler(
            self::createStub(UserRepository::class),
            $passwordHasher,
            $transaction,
            new CreatePersonalWorkspaceHandler($workspaces, 'TASK-', 1),
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A persisted account must have an identifier.');

        $register(new RegisterUserCommand('new-account', 'valid-password'));
    }

    /**
     * Rejects attempts to serialize an account before it has been saved.
     */
    public function testUserResponseRequiresAPersistedUser(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A user must be persisted before it can be returned from the API.');

        UserResponse::fromUser(new User('new-account'));
    }

    /**
     * Reports firewall misconfiguration if the logout route reaches its controller.
     */
    public function testLogoutMustBeHandledByTheFirewall(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The security firewall must handle logout.');

        (new LogoutController())();
    }

    /**
     * Prevents reading a task on behalf of an account with no persisted ID.
     */
    public function testTaskControllerRequiresAPersistedUser(): void
    {
        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::never())->method('findForMember');
        $controller = new TaskController(new TaskQueries($tasks));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A persisted account must have an identifier.');

        $controller->get(
            new User('new-account'),
            '00000000-0000-4000-8000-000000000001',
            '00000000-0000-4000-8000-000000000002',
        );
    }

    /**
     * Prevents looking up workspaces for an account that has no persisted ID.
     */
    public function testWorkspaceListRequiresAPersistedUser(): void
    {
        $workspaces = $this->createMock(WorkspaceRepository::class);
        $workspaces->expects(self::never())->method('listForMember');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A persisted account must have an identifier.');

        (new ListWorkspacesController())(new User('new-account'), new ListWorkspacesHandler($workspaces));
    }
}
