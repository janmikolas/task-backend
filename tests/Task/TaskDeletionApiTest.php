<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Checks that task deletion hides the resource and preserves the stored history.
 */
final class TaskDeletionApiTest extends ApiTestCase
{
    /**
     * Keeps the task and revisions in the database while rejecting later requests for it.
     */
    public function testDeletedTaskIsHiddenAndKeepsItsHistory(): void
    {
        $this->register('soft-delete-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $tasksPath = $workspacePath . '/tasks';

        $this->client->request('GET', $workspacePath . '/task-series');
        self::assertResponseIsSuccessful();
        $series = $this->responseJson()[0];
        self::assertIsArray($series);
        $seriesUuid = $series['uuid'];
        self::assertIsString($seriesUuid);

        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Draft ticket',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $uuid = $this->responseJson()['uuid'];
        self::assertIsString($uuid);
        $taskPath = $tasksPath . '/' . $uuid;

        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Reviewed ticket',
        ], [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"2"');

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $connection = $entityManager->getConnection();
        $parameters = [
            'uuid' => $uuid,
        ];
        $historySql = 'SELECT * FROM jm_task_history WHERE task_uuid = :uuid ORDER BY version';
        $history = $connection->fetchAllAssociative($historySql, $parameters);
        self::assertCount(2, $history);

        $this->client->request('DELETE', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        foreach ([$tasksPath, $tasksPath . '?seriesUuid=' . $seriesUuid] as $listPath) {
            $this->client->request('GET', $listPath);
            self::assertResponseIsSuccessful();
            self::assertSame([], $this->responseJson());
        }

        $this->client->request('GET', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Renamed after deletion',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('DELETE', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $stored = $connection->fetchAssociative(
            'SELECT title, version, deleted_at FROM jm_task WHERE uuid = :uuid',
            $parameters,
        );
        self::assertIsArray($stored);
        self::assertSame('Reviewed ticket', $stored['title']);
        self::assertSame(2, $stored['version']);
        self::assertIsString($stored['deleted_at']);
        self::assertSame($history, $connection->fetchAllAssociative($historySql, $parameters));
    }

    /** Limits deletion attempts by account and preserves the task when the limit is exhausted. */
    public function testDeletionRateLimitIsPerAccount(): void
    {
        $this->register('another-deleter');
        $this->register('task-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $tasksPath = $workspacePath . '/tasks';
        $this->client->jsonRequest('PUT', $workspacePath . '/members/another-deleter', [
            'role' => 'editor',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $taskPaths = [];

        for ($number = 1; $number <= 21; $number++) {
            $this->client->jsonRequest('POST', $tasksPath, [
                'title' => 'Task ' . $number,
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
            $uuid = $this->responseJson()['uuid'];
            self::assertIsString($uuid);
            $taskPaths[] = $tasksPath . '/' . $uuid;
        }

        $remainingTask = array_pop($taskPaths);
        self::assertIsString($remainingTask);

        foreach ($taskPaths as $taskPath) {
            $this->client->request('DELETE', $taskPath);
            self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        }

        $this->client->setServerParameter('REMOTE_ADDR', self::newClientIp());
        $this->client->request('DELETE', $remainingTask);
        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSame([
            'message' => 'Too Many Requests',
        ], $this->responseJson());
        $retryAfter = $this->client->getResponse()->headers->get('Retry-After');
        self::assertIsString($retryAfter);
        self::assertTrue(ctype_digit($retryAfter));
        self::assertGreaterThan(0, (int) $retryAfter);
        self::assertLessThanOrEqual(61, (int) $retryAfter);

        $this->client->request('GET', $remainingTask);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $this->signIn('another-deleter');
        $this->client->request('DELETE', $remainingTask);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    /** A rate-limit decision that expires before sending the response still requires a positive retry delay. */
    public function testExpiredRateLimitDecisionStillReturnsAPositiveRetryDelay(): void
    {
        $this->register('rate-limited-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $limiter = self::createStub(LimiterInterface::class);
        $limiter->method('consume')->willReturn(new RateLimit(0, new DateTimeImmutable('@0'), false, 20));
        $factory = self::createStub(RateLimiterFactoryInterface::class);
        $factory->method('create')->willReturn($limiter);
        self::getContainer()->set('limiter.task_deletion', $factory);

        $this->client->request('DELETE', $workspacePath . '/tasks/00000000-0000-4000-8000-000000000001');

        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertResponseHeaderSame('Retry-After', '1');
    }
}
