<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the URL returned when a task is created.
 */
final class TaskCreationApiTest extends ApiTestCase
{
    /**
     * The Location header identifies the newly created task's API detail.
     */
    public function testCreatedTaskLocationCanBeFollowed(): void
    {
        $this->register('task-creator');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';

        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Draft release notes',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $task = $this->responseJson();
        $taskUuid = $task['uuid'] ?? null;
        self::assertIsString($taskUuid);
        $location = $this->client->getResponse()->headers->get('Location');
        self::assertSame($tasksPath . '/' . $taskUuid, $location);

        $this->client->request('GET', $location);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($task, $this->responseJson());
    }

    /** Shares one creation limit across an account's workspaces and IP addresses. */
    public function testTaskCreationRateLimitIsPerAccount(): void
    {
        $this->register('task-author');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $this->register('other-owner');
        $otherWorkspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $otherTasksPath = $otherWorkspacePath . '/tasks';
        $this->client->jsonRequest('PUT', $otherWorkspacePath . '/members/task-author', [
            'role' => 'editor',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->signIn('task-author');
        $this->client->jsonRequest('POST', $otherTasksPath, [
            'title' => 'Shared task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        for ($number = 1; $number < 30; $number++) {
            $this->client->jsonRequest('POST', $tasksPath, [
                'title' => 'Task ' . $number,
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        }

        $this->client->setServerParameter('REMOTE_ADDR', self::newClientIp());
        $this->client->jsonRequest('POST', $otherTasksPath, [
            'title' => 'Over the limit',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSame([
            'message' => 'Too Many Requests',
        ], $this->responseJson());
        $retryAfter = $this->client->getResponse()->headers->get('Retry-After');
        self::assertIsString($retryAfter);
        self::assertTrue(ctype_digit($retryAfter));
        self::assertLessThanOrEqual(61, (int) $retryAfter);

        $this->client->request('GET', $otherTasksPath);
        self::assertResponseIsSuccessful();
        self::assertSame(['Shared task'], array_column($this->responseJson(), 'title'));

        $this->signIn('other-owner');
        $this->client->jsonRequest('POST', $otherTasksPath, [
            'title' => 'Another account can still create tasks',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }
}
