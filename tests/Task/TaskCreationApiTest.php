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
}
