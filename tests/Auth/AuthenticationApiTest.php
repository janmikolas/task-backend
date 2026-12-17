<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Domain\Entity\User;
use App\Task\Application\Port\TaskSeriesWriter;
use App\Tests\Support\ApiTestCase;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the public authentication endpoints through Symfony's HTTP kernel.
 */
final class AuthenticationApiTest extends ApiTestCase
{
    private const string USERNAME = 'api-test-user';

    private const string COOKIE_NAME = 'task_auth';

    /**
     * Confirms that registration issues a cookie and returns the signed-in user.
     */
    public function testRegistrationSignsInTheNewUser(): void
    {
        $this->client->request('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $this->client->jsonRequest('POST', '/api/auth/register', $this->credentials());
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertResponseHasCookie(self::COOKIE_NAME, '/api');
        $registration = $this->client->getResponse()->getContent();
        self::assertIsString($registration);
        self::assertJsonStringEqualsJsonString('{"id":1,"username":"api-test-user"}', $registration);

        $this->client->request('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        $currentUser = $this->client->getResponse()->getContent();
        self::assertIsString($currentUser);
        self::assertJsonStringEqualsJsonString($registration, $currentUser);
    }

    /** Rolls back the account and workspace when provisioning the default series fails. */
    public function testRegistrationRollsBackWhenDefaultSeriesCannotBeCreated(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $connection = $entityManager->getConnection();
        $series = $this->createMock(TaskSeriesWriter::class);
        $series->expects(self::once())->method('add')->willThrowException(new RuntimeException('Cannot add series.'));
        self::getContainer()->set(TaskSeriesWriter::class, $series);

        $this->client->jsonRequest('POST', '/api/auth/register', $this->credentials());

        self::assertResponseStatusCodeSame(Response::HTTP_INTERNAL_SERVER_ERROR);
        self::assertNull($this->client->getCookieJar()->get(self::COOKIE_NAME, '/api'));
        self::assertSame([], $connection->fetchFirstColumn('SELECT id FROM jm_user'));
        self::assertSame([], $connection->fetchFirstColumn('SELECT uuid FROM jm_workspace'));
        self::assertSame([], $connection->fetchFirstColumn('SELECT workspace_uuid FROM jm_workspace_user'));
    }

    /**
     * Confirms that login checks the password and logout revokes the previously issued JWT.
     */
    public function testLoginAndLogoutRevokeTheAuthenticationCookie(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/register', $this->credentials());
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $this->client->getCookieJar()->clear();

        $this->client->jsonRequest('POST', '/api/auth/login', $this->credentials('wrong-password'));
        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $this->client->jsonRequest('POST', '/api/auth/login', $this->credentials());
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $cookie = $this->client->getCookieJar()->get(self::COOKIE_NAME, '/api');
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertTrue($cookie->isHttpOnly());

        $this->client->request('POST', '/api/auth/logout');
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        self::assertNull($this->client->getCookieJar()->get(self::COOKIE_NAME, '/api'));

        $this->client->getCookieJar()->set($cookie);
        $this->client->request('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Confirms that attempting to register an existing username returns a conflict.
     */
    public function testDuplicateRegistrationReturnsConflict(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/register', $this->credentials());
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $this->client->jsonRequest('POST', '/api/auth/register', $this->credentials());
        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    /**
     * Rejects non-JSON credentials for both public authentication endpoints.
     */
    public function testLoginAndRegistrationRequireJson(): void
    {
        foreach (['/api/auth/login', '/api/auth/register'] as $path) {
            $this->client->request('POST', $path, server: [
                'CONTENT_TYPE' => 'text/plain',
            ], content: 'credentials');

            self::assertResponseStatusCodeSame(Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
            self::assertSame([
                'message' => 'Send credentials as application/json.',
            ], $this->responseJson());
        }
    }

    /**
     * Reports malformed JSON without issuing an authentication cookie.
     */
    public function testRegistrationRejectsMalformedJson(): void
    {
        $this->client->request('POST', '/api/auth/register', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{');

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame([
            'message' => 'Invalid JSON.',
        ], $this->responseJson());
        self::assertNull($this->client->getCookieJar()->get(self::COOKIE_NAME, '/api'));
    }

    /**
     * Rejects invalid registration credentials before creating an authenticated session.
     *
     * @param array{username?: string, password?: string|list<string>} $credentials
     */
    #[DataProvider('invalidRegistrationCredentials')]
    public function testRegistrationRejectsInvalidCredentials(array $credentials, string $message): void
    {
        $this->client->jsonRequest('POST', '/api/auth/register', $credentials);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame([
            'message' => $message,
        ], $this->responseJson());
        self::assertNull($this->client->getCookieJar()->get(self::COOKIE_NAME, '/api'));
    }

    /**
     * Rejects a legacy account with an empty username when Doctrine hydrates it from storage.
     */
    public function testHydratedAccountRequiresAUsername(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->getConnection()->insert('jm_user', [
            'username' => '',
            'password' => 'unused-password-hash',
        ]);
        $user = $entityManager->getRepository(User::class)->findOneBy([
            'username' => '',
        ]);
        self::assertInstanceOf(User::class, $user);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A user must have a username.');

        $user->getUserIdentifier();
    }

    /**
     * Supplies missing, malformed, and invalid credentials.
     *
     * @return iterable<string, array{array{username?: string, password?: string|list<string>}, string}>
     */
    public static function invalidRegistrationCredentials(): iterable
    {
        yield 'invalid username' => [
            [
                'username' => 'invalid user',
                'password' => self::PASSWORD,
            ],
            'Use 3 to 30 letters, digits, dots, underscores or hyphens for the username.',
        ];

        yield 'missing username' => [
            [
                'password' => self::PASSWORD,
            ],
            'Use 3 to 30 letters, digits, dots, underscores or hyphens for the username.',
        ];

        $message = 'Use a password of 8 to 72 bytes without null characters.';

        yield 'missing password' => [[
            'username' => self::USERNAME,
        ], $message];

        yield 'non-string password' => [[
            'username' => self::USERNAME,
            'password' => [self::PASSWORD],
        ], $message];

        yield 'short password' => [[
            'username' => self::USERNAME,
            'password' => 'short',
        ], $message];

        yield 'long password' => [[
            'username' => self::USERNAME,
            'password' => str_repeat('x', 73),
        ], $message];

        yield 'null byte in password' => [[
            'username' => self::USERNAME,
            'password' => "password\0",
        ], $message];
    }

    /**
     * Provides the JSON body shared by the authentication endpoints.
     *
     * @return array{username: string, password: string}
     */
    private function credentials(string $password = self::PASSWORD): array
    {
        return [
            'username' => self::USERNAME,
            'password' => $password,
        ];
    }
}
