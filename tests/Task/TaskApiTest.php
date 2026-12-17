<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies workspace tasks and their numbering series through the HTTP API.
 */
final class TaskApiTest extends ApiTestCase
{
    /**
     * Verifies that an owner can manage tasks and that deleting one preserves the sequence.
     */
    public function testOwnerCanManageTasksAndDeletedKeysAreNotReused(): void
    {
        $this->register('task-owner');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([], $this->responseJson());

        $task = $this->createTask($tasksPath, [
            'title' => 'Draft release notes',
            'description' => "\t\nInclude the API changes.\n\n  Add examples. \r\n",
        ]);
        $taskUuid = $this->resourceUuid($task);
        $taskPath = $tasksPath . '/' . $taskUuid;
        self::assertSame([
            'uuid' => $taskUuid,
            'key' => 'TASK-1',
            'title' => 'Draft release notes',
            'description' => "Include the API changes.\n\n  Add examples.",
            'done' => false,
            'version' => 1,
        ], $task);

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([$task], $this->responseJson());

        $changes = [
            'title' => 'Publish release notes',
            'description' => " \nInclude the schema changes.\n\t",
        ];
        $updated = array_replace($task, $changes);
        $updated['description'] = 'Include the schema changes.';
        $updated['version'] = 2;
        $this->client->jsonRequest('PATCH', $taskPath, $changes);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($updated, $this->responseJson());

        $completion = [
            'done' => true,
        ];
        $completed = array_replace($updated, $completion, [
            'version' => 3,
        ]);
        $this->client->jsonRequest('PATCH', $taskPath, $completion);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($completed, $this->responseJson());

        $this->client->request('GET', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($completed, $this->responseJson());

        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => false,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $reopened = array_replace($updated, [
            'version' => 4,
        ]);
        self::assertSame($reopened, $this->responseJson());

        $this->client->request('GET', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($reopened, $this->responseJson());

        $this->client->request('DELETE', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->client->request('GET', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $nextTask = $this->createTask($tasksPath, [
            'title' => 'Verify the published notes',
        ]);
        self::assertSame('TASK-2', $nextTask['key']);
        self::assertSame('', $nextTask['description']);

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([$nextTask], $this->responseJson());
    }

    /**
     * Rejects stale writes and records only effective changes in version order.
     */
    public function testTaskVersionGuardsEditsAndRecordsHistory(): void
    {
        $this->register('revision-owner');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $task = $this->createTask($tasksPath, [
            'title' => 'Draft',
            'description' => 'Notes',
        ]);
        $taskPath = $tasksPath . '/' . $this->resourceUuid($task);

        $this->client->request('GET', $taskPath);
        self::assertResponseHeaderSame('ETag', '"1"');
        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Published',
        ], [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"2"');
        self::assertSame('Notes', $this->responseJson()['description']);

        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Stale draft',
        ], [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_FAILED);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'description' => " \nNotes\t",
        ], [
            'HTTP_IF_MATCH' => '"2"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"2"');

        $this->client->jsonRequest('PATCH', $taskPath, [
            'description' => "\t\n \u{00A0}",
        ], [
            'HTTP_IF_MATCH' => '"2"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"3"');
        self::assertSame('Published', $this->responseJson()['title']);

        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseIsSuccessful();
        $history = $this->responseJson();
        self::assertCount(3, $history);
        self::assertIsArray($history[0]);
        self::assertIsArray($history[1]);
        self::assertIsArray($history[2]);
        self::assertSame(3, $history[0]['version']);
        self::assertSame('revision-owner', $history[0]['author']);
        self::assertIsString($history[0]['changedAt']);
        self::assertEquals([
            [
                'field' => 'description',
                'before' => 'Notes',
                'after' => '',
            ],
        ], $history[0]['changes']);
        self::assertEquals([
            [
                'field' => 'title',
                'before' => 'Draft',
                'after' => 'Published',
            ],
        ], $history[1]['changes']);
        self::assertSame([], $history[2]['changes']);
    }

    /**
     * Verifies that series have independent counters and that filtering survives renaming.
     */
    public function testOwnerCanManageSeriesAndFilterTheirTasks(): void
    {
        $this->register('series-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $tasksPath = $workspacePath . '/tasks';
        $seriesPath = $workspacePath . '/task-series';

        $this->client->request('GET', $seriesPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $seriesList = $this->responseJson();
        self::assertCount(1, $seriesList);
        $defaultSeries = $seriesList[0];
        self::assertIsArray($defaultSeries);
        self::assertTrue($defaultSeries['isDefault']);

        $this->client->jsonRequest('POST', $seriesPath, [
            'prefix' => 'OPS',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $customSeries = $this->responseJson();
        $seriesUuid = $this->resourceUuid($customSeries);
        self::assertSame([
            'uuid' => $seriesUuid,
            'name' => 'OPS',
            'prefix' => 'OPS-',
            'digitCount' => 1,
            'isDefault' => false,
        ], $customSeries);

        $firstCustom = $this->createTask($tasksPath, [
            'title' => 'Review logs',
            'seriesUuid' => $seriesUuid,
        ]);
        $defaultTask = $this->createTask($tasksPath, [
            'title' => 'Update documentation',
        ]);
        $secondCustom = $this->createTask($tasksPath, [
            'title' => 'Rotate logs',
            'seriesUuid' => $seriesUuid,
        ]);
        self::assertSame('OPS-1', $firstCustom['key']);
        self::assertSame('TASK-1', $defaultTask['key']);
        self::assertSame('OPS-2', $secondCustom['key']);

        $renamedSeries = array_replace($customSeries, [
            'name' => 'Operations',
        ]);
        $this->client->jsonRequest('PATCH', $seriesPath . '/' . $seriesUuid, [
            'name' => 'Operations',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($renamedSeries, $this->responseJson());

        $this->client->request('GET', $seriesPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([$defaultSeries, $renamedSeries], $this->responseJson());

        $this->client->request('GET', $tasksPath . '?seriesUuid=' . $seriesUuid);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([$firstCustom, $secondCustom], $this->responseJson());

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([$defaultTask, $firstCustom, $secondCustom], $this->responseJson());

        $this->client->jsonRequest('POST', $seriesPath, [
            'prefix' => 'ops-',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    /**
     * Rejects using a series from another workspace to filter, create, or rename resources.
     */
    public function testWorkspaceRejectsASeriesFromAnotherWorkspace(): void
    {
        $this->register('other-series-owner');
        $otherWorkspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $this->client->jsonRequest('POST', $otherWorkspacePath . '/task-series', [
            'prefix' => 'OTHER',
            'name' => 'External work',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $foreignSeries = $this->responseJson();
        self::assertSame('External work', $foreignSeries['name']);
        $foreignSeriesUuid = $this->resourceUuid($foreignSeries);

        $this->register('isolated-series-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $tasksPath = $workspacePath . '/tasks';

        $this->client->request('GET', $tasksPath . '?seriesUuid=' . $foreignSeriesUuid);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Unrelated task',
            'seriesUuid' => $foreignSeriesUuid,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->jsonRequest('PATCH', $workspacePath . '/task-series/' . $foreignSeriesUuid, [
            'name' => 'Unrelated series',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([], $this->responseJson());

        $this->signIn('other-series-owner');
        $this->client->request('GET', $otherWorkspacePath . '/task-series');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertContains($foreignSeries, $this->responseJson());
    }

    /**
     * Creates a task through the API and returns its response body.
     *
     * @param array{title: string, description?: string, seriesUuid?: string} $fields
     *
     * @return array<array-key, mixed>
     */
    private function createTask(string $tasksPath, array $fields): array
    {
        $this->client->jsonRequest('POST', $tasksPath, $fields);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return $this->responseJson();
    }

    /**
     * Extracts the UUID from a task or series response.
     *
     * @param array<array-key, mixed> $resource
     */
    private function resourceUuid(array $resource): string
    {
        self::assertIsString($resource['uuid']);

        return $resource['uuid'];
    }
}
