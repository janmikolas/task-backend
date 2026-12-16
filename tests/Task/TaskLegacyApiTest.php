<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks that task operations preserve data from before the write limits and history feature.
 */
final class TaskLegacyApiTest extends ApiTestCase
{
    /**
     * Keeps pre-existing text readable and editable through a partial update.
     */
    public function testTaskWithLegacyTitleCanStillBeCompleted(): void
    {
        $this->register('legacy-task-owner');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Draft',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $taskUuid = $this->responseJson()['uuid'];
        self::assertIsString($taskUuid);
        $taskPath = $tasksPath . '/' . $taskUuid;
        $legacyTitle = str_repeat('ž', 201);

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->getConnection()->update('jm_task', [
            'title' => $legacyTitle,
        ], [
            'uuid' => $taskUuid,
        ]);
        $entityManager->getConnection()->delete('jm_task_history', [
            'task_uuid' => $taskUuid,
        ]);
        $entityManager->clear();

        $this->client->request('GET', $taskPath);
        self::assertResponseIsSuccessful();
        self::assertSame($legacyTitle, $this->responseJson()['title']);

        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseJson());

        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ], [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"2"');
        self::assertSame($legacyTitle, $this->responseJson()['title']);
        self::assertTrue($this->responseJson()['done']);
    }
}
