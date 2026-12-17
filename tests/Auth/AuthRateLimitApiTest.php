<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/** Verifies authentication throttling through the login firewall and registration route. */
final class AuthRateLimitApiTest extends ApiTestCase
{
    /** Blocks the next attempt for an exhausted username and IP pair. */
    public function testLimitsFailedLoginsForTheSameUsernameAndIp(): void
    {
        $this->register('limited-user');
        $this->register('another-user');
        $this->client->getCookieJar()->clear();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->logIn('limited-user', 'invalid-password');
            self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        }

        $this->logIn('limited-user', self::PASSWORD);
        $this->assertRateLimited(60);
        self::assertNull($this->client->getCookieJar()->get('task_auth', '/api'));

        $this->signIn('another-user');

        $this->client->setServerParameter('REMOTE_ADDR', self::newClientIp());
        $this->signIn('limited-user');
    }

    /** Counts failed logins for different usernames against the same IP limit. */
    public function testLimitsFailedLoginsAcrossUsernamesForTheSameIp(): void
    {
        $this->register('known-user');
        $this->client->getCookieJar()->clear();

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $this->logIn('unknown-' . $attempt, 'invalid-password');
            self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        }

        $this->logIn('known-user', self::PASSWORD);
        $this->assertRateLimited(60);
    }

    /** Counts successful registrations and duplicate attempts against an independent IP limit. */
    public function testLimitsRegistrationRequestsPerIp(): void
    {
        $this->register('registered-user');

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->client->jsonRequest('POST', '/api/auth/register', [
                'username' => 'registered-user',
                'password' => self::PASSWORD,
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
        }

        $this->client->getCookieJar()->clear();
        $this->client->jsonRequest('POST', '/api/auth/register', [
            'username' => 'new-user',
            'password' => self::PASSWORD,
        ]);
        $this->assertRateLimited(900);
        self::assertNull($this->client->getCookieJar()->get('task_auth', '/api'));
        $this->signIn('registered-user');

        $this->client->setServerParameter('REMOTE_ADDR', self::newClientIp());
        $this->register('new-user');
    }

    /** Submits the specified credentials through the JSON login route. */
    private function logIn(string $username, string $password): void
    {
        $this->client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    /** Checks the HTTP error and the duration before a new attempt can be accepted. */
    private function assertRateLimited(int $windowSeconds): void
    {
        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSame([
            'message' => 'Too Many Requests',
        ], $this->responseJson());
        $retryAfter = $this->client->getResponse()->headers->get('Retry-After');
        self::assertIsString($retryAfter);
        self::assertTrue(ctype_digit($retryAfter));
        self::assertGreaterThan(0, (int) $retryAfter);
        self::assertLessThanOrEqual($windowSeconds + 1, (int) $retryAfter);
    }
}
