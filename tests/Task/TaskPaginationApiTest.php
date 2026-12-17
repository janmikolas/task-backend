<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/** Verifies bounded queries, stable ordering, and navigation links over HTTP. */
final class TaskPaginationApiTest extends ApiTestCase
{
    /** Lists tasks in number order and preserves a selected series in pagination links. */
    public function testListsTaskPagesWithSeriesFilter(): void
    {
        $this->register('task-page-owner');
        $workspace = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $tasks = $workspace . '/tasks';

        for ($number = 1; $number <= 21; ++$number) {
            $this->createTask($tasks, 'Task ' . $number);
        }

        $this->client->request('GET', $tasks);
        self::assertResponseIsSuccessful();
        self::assertSame(range(1, 20), $this->taskNumbers());
        self::assertResponseHeaderSame('Link', '<' . $tasks . '?limit=20&offset=20>; rel="next"');

        $this->client->request('GET', $tasks . '?page=2');
        self::assertResponseIsSuccessful();
        self::assertSame([21], $this->taskNumbers());
        self::assertResponseHeaderSame('Link', '<' . $tasks . '?limit=20&page=1>; rel="prev"');

        $this->client->request('GET', $tasks . '?offset=2&limit=2');
        self::assertResponseIsSuccessful();
        self::assertSame([3, 4], $this->taskNumbers());

        $this->client->jsonRequest('POST', $workspace . '/task-series', [
            'prefix' => 'OPS',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $series = $this->responseJson()['uuid'];
        self::assertIsString($series);
        $this->createTask($tasks, 'First operations task', $series);
        $this->createTask($tasks, 'Second operations task', $series);

        $filtered = $tasks . '?seriesUuid=' . $series . '&limit=1';
        $this->client->request('GET', $filtered . '&page=1');
        self::assertResponseIsSuccessful();
        self::assertSame([1], $this->taskNumbers());
        self::assertResponseHeaderSame('Link', '<' . $filtered . '&page=2>; rel="next"');

        $this->client->request('GET', $filtered . '&page=2');
        self::assertResponseIsSuccessful();
        self::assertSame([2], $this->taskNumbers());

        $this->client->request('GET', $filtered . '&page=3');
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseJson());
    }

    /** Slices revision history in descending version order. */
    public function testListsHistoryPages(): void
    {
        $this->register('history-page-owner');
        $tasks = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $taskPath = $tasks . '/' . $this->createTask($tasks, 'Draft');

        for ($version = 2; $version <= 22; ++$version) {
            $this->client->jsonRequest('PATCH', $taskPath, [
                'title' => 'Draft ' . $version,
            ], [
                'HTTP_IF_MATCH' => sprintf('"%d"', $version - 1),
            ]);
            self::assertResponseIsSuccessful();
        }

        $history = $taskPath . '/history';
        $this->client->request('GET', $history . '?page=1');
        self::assertResponseIsSuccessful();
        self::assertSame(range(22, 3), array_column($this->responseJson(), 'version'));
        self::assertResponseHeaderSame('Link', '<' . $history . '?limit=20&page=2>; rel="next"');

        $this->client->request('GET', $history . '?offset=20&limit=20');
        self::assertResponseIsSuccessful();
        self::assertSame([2, 1], array_column($this->responseJson(), 'version'));
        self::assertResponseHeaderSame('Link', '<' . $history . '?limit=20&offset=0>; rel="prev"');
    }

    /** Rejects invalid offsets, pages and oversized limits for either collection. */
    #[DataProvider('invalidPagination')]
    public function testRejectsInvalidPagination(string $query): void
    {
        $this->register('pagination-owner');
        $tasks = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $history = $tasks . '/' . $this->createTask($tasks, 'Draft') . '/history';

        foreach ([$tasks, $history] as $path) {
            $this->client->request('GET', $path . '?' . $query);
            self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function invalidPagination(): iterable
    {
        yield 'oversized limit' => ['limit=101'];
        yield 'empty limit' => ['limit=0'];
        yield 'negative offset' => ['offset=-1'];
        yield 'non-integer offset' => ['offset=1.5'];
        yield 'invalid page' => ['page=0'];
        yield 'mixed navigation parameters' => ['page=1&offset=0'];
    }

    /** Adds a task and returns its identity. */
    private function createTask(string $path, string $title, ?string $seriesUuid = null): string
    {
        $fields = $seriesUuid === null ? [
            'title' => $title,
        ] : [
            'title' => $title,
            'seriesUuid' => $seriesUuid,
        ];
        $this->client->jsonRequest('POST', $path, $fields);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $uuid = $this->responseJson()['uuid'];
        self::assertIsString($uuid);

        return $uuid;
    }

    /** @return list<int> */
    private function taskNumbers(): array
    {
        return array_map(static function (mixed $key): int {
            self::assertIsString($key);
            $separator = strrpos($key, '-');
            self::assertIsInt($separator);

            return (int) substr($key, $separator + 1);
        }, array_column($this->responseJson(), 'key'));
    }
}
