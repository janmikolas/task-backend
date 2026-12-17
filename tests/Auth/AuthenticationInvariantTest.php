<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Application\Command\RegisterUserCommand;
use App\Auth\Application\CommandHandler\RegisterUserHandler;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\UserRepository;
use App\Auth\Domain\Security\PasswordHasher;
use App\Auth\Presentation\Http\Controller\LogoutController;
use App\Auth\Presentation\Http\EventListener\LoginRateLimitListener;
use App\Auth\Presentation\Http\EventListener\LogoutResponseListener;
use App\Auth\Presentation\Http\Response\UserResponse;
use App\Shared\Application\Port\Transaction;
use App\Task\Application\CommandHandler\CreateDefaultTaskSeriesWithinTransactionHandler;
use App\Task\Application\Port\TaskSeriesWriter;
use App\Task\Application\QueryHandler\GetTaskHandler;
use App\Task\Domain\Repository\TaskRepository;
use App\Task\Presentation\Http\Controller\TaskController;
use App\Workspace\Application\CommandHandler\CreatePersonalWorkspaceHandler;
use App\Workspace\Application\Port\WorkspaceReader;
use App\Workspace\Application\QueryHandler\ListWorkspacesHandler;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use App\Workspace\Presentation\Http\Controller\ListWorkspacesController;
use Closure;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\Event\RateLimitExceededEvent;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\Security\Http\Event\LogoutEvent;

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
        $transaction = self::createStub(Transaction::class);
        $transaction->method('run')->willReturnCallback(static function (Closure $register): void {
            $register();
        });
        $series = self::createStub(TaskSeriesWriter::class);
        $register = new RegisterUserHandler(
            self::createStub(UserRepository::class),
            $passwordHasher,
            $transaction,
            new CreatePersonalWorkspaceHandler(
                $workspaces,
                new CreateDefaultTaskSeriesWithinTransactionHandler($series, 'TASK-', 1),
                $transaction,
            ),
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

    /** Supplies an empty response for logout so the firewall can skip its redirect. */
    public function testLogoutEventReceivesAnEmptySuccessResponse(): void
    {
        $event = new LogoutEvent(Request::create('/api/auth/logout', 'POST'), null);
        (new LogoutResponseListener())->onLogout($event);

        $response = $event->getResponse();
        self::assertInstanceOf(Response::class, $response);
        self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }

    /** Keeps Retry-After positive even when the rejected login's wait has already elapsed. */
    public function testExpiredLoginLimitStillIncludesARetryDelay(): void
    {
        $limit = new RateLimit(0, new DateTimeImmutable('@0'), false, 1);

        try {
            (new LoginRateLimitListener())(new RateLimitExceededEvent($limit));
        } catch (TooManyRequestsHttpException $exception) {
            self::assertSame(Response::HTTP_TOO_MANY_REQUESTS, $exception->getStatusCode());
            self::assertSame([
                'Retry-After' => 1,
            ], $exception->getHeaders());
        }
    }

    /**
     * Prevents reading a task on behalf of an account with no persisted ID.
     */
    public function testTaskControllerRequiresAPersistedUser(): void
    {
        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::never())->method('findForMember');
        $controller = new TaskController();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A persisted account must have an identifier.');

        $controller->get(
            new User('new-account'),
            '00000000-0000-4000-8000-000000000001',
            '00000000-0000-4000-8000-000000000002',
            new GetTaskHandler($tasks),
        );
    }

    /**
     * Prevents looking up workspaces for an account that has no persisted ID.
     */
    public function testWorkspaceListRequiresAPersistedUser(): void
    {
        $workspaces = $this->createMock(WorkspaceReader::class);
        $workspaces->expects(self::never())->method('listForMember');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A persisted account must have an identifier.');

        (new ListWorkspacesController())(new User('new-account'), new ListWorkspacesHandler($workspaces));
    }
}
