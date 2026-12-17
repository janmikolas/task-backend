<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies task version preconditions and the resulting change history.
 */
final class TaskVersionApiTest extends ApiTestCase
{
    /**
     * Requires a version for text edits and checks any version supplied for completion updates.
     */
    public function testTextEditsRequireIfMatch(): void
    {
        [$taskPath, $task] = $this->createDraft('version-owner');

        $unversionedEdits = [
            [
                'title' => 'Published',
            ],
            [
                'description' => '',
            ],
            [
                'title' => 'Published',
                'done' => true,
            ],
        ];

        foreach ($unversionedEdits as $edits) {
            $this->client->jsonRequest('PATCH', $taskPath, $edits);
            self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_REQUIRED);
            self::assertSame([
                'message' => 'Send the current task ETag in If-Match when updating the title or description.',
            ], $this->responseJson());
        }

        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => ' ',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ], [
            'HTTP_IF_MATCH' => '1',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ], [
            'HTTP_IF_MATCH' => sprintf('"%d0"', PHP_INT_MAX),
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ], [
            'HTTP_IF_MATCH' => '"2"',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_FAILED);

        $this->client->request('GET', $taskPath);
        self::assertResponseHeaderSame('ETag', '"1"');
        self::assertSame($task, $this->responseJson());

        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Published',
            'done' => true,
        ], [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('ETag', '"2"');
        self::assertSame(array_replace($task, [
            'title' => 'Published',
            'done' => true,
            'version' => 2,
        ]), $this->responseJson());
    }

    /** Accepts a replay of an applied update without writing another revision. */
    public function testAcceptsAnAlreadyAppliedUpdateWithAnOlderETag(): void
    {
        [$taskPath, $task] = $this->createDraft('replay-owner');
        $changes = [
            'title' => 'Published',
            'description' => " New notes\n",
            'done' => true,
        ];
        $updated = array_replace($task, $changes, [
            'description' => 'New notes',
            'version' => 2,
        ]);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->client->jsonRequest('PATCH', $taskPath, $changes, [
                'HTTP_IF_MATCH' => '"1"',
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_OK);
            self::assertResponseHeaderSame('ETag', '"2"');
            self::assertSame($updated, $this->responseJson());
        }

        $this->client->jsonRequest('PATCH', $taskPath, array_replace($changes, [
            'done' => false,
        ]), [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_FAILED);

        $this->client->jsonRequest('PATCH', $taskPath, $changes, [
            'HTTP_IF_MATCH' => '"3"',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_FAILED);

        $this->client->jsonRequest('PATCH', $taskPath, $changes);
        self::assertResponseStatusCodeSame(Response::HTTP_PRECONDITION_REQUIRED);

        $this->client->request('GET', $taskPath);
        self::assertResponseHeaderSame('ETag', '"2"');
        self::assertSame($updated, $this->responseJson());

        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseIsSuccessful();
        self::assertSame([2, 1], array_column($this->responseJson(), 'version'));
    }

    /**
     * Rejects stale writes and records only effective changes in version order.
     */
    public function testTaskVersionGuardsEditsAndRecordsHistory(): void
    {
        [$taskPath] = $this->createDraft('revision-owner');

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
     * Registers an owner and creates a draft for the version checks.
     *
     * @return array{string, array<array-key, mixed>}
     */
    private function createDraft(string $username): array
    {
        $this->register($username);
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Draft',
            'description' => 'Notes',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $task = $this->responseJson();
        $uuid = $task['uuid'];
        self::assertIsString($uuid);

        return [$tasksPath . '/' . $uuid, $task];
    }
}
