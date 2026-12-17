<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Exception\TaskFieldErrorCode;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks request validation at the task and task series API boundaries.
 */
final class TaskValidationApiTest extends ApiTestCase
{
    private const string RESOURCE_UUID = '00000000-0000-4000-8000-000000000001';

    /**
     * Rejects incorrect content types, malformed JSON, and invalid fields before saving changes.
     */
    #[DataProvider('invalidRequests')]
    public function testRejectsInvalidRequests(
        string $method,
        string $path,
        string $contentType,
        string $body,
        int $status,
    ): void {
        $this->register('validation-owner');
        $workspacePath = '/api/workspaces/' . $this->ownerWorkspaceUuid();
        $this->client->request($method, $workspacePath . $path, server: [
            'CONTENT_TYPE' => $contentType,
        ], content: $body);

        self::assertResponseStatusCodeSame($status);
    }

    /**
     * Exposes the same code and message when an invalid value is created or edited.
     *
     * @param array<string, string|int|null> $fields
     */
    #[DataProvider('invalidTextFields')]
    public function testReportsTheSameTaskFieldErrorOnCreateAndUpdate(array $fields, TaskFieldErrorCode $error): void
    {
        $this->register('validation-owner');
        $tasksPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/tasks';
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Draft',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $taskUuid = $this->responseJson()['uuid'];
        self::assertIsString($taskUuid);

        $this->client->jsonRequest('POST', $tasksPath, $fields + [
            'title' => 'Draft',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $creationError = $this->responseJson();
        self::assertSame($error->value, $creationError['errorCode']);
        self::assertIsString($creationError['message']);

        $this->client->jsonRequest('PATCH', $tasksPath . '/' . $taskUuid, $fields, [
            'HTTP_IF_MATCH' => '"1"',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame($creationError, $this->responseJson());
    }

    /**
     * Supplies values rejected by request type checks or by the task domain.
     *
     * @return iterable<string, array{array<string, string|int|null>, TaskFieldErrorCode}>
     */
    public static function invalidTextFields(): iterable
    {
        yield 'non-text title' => [[
            'title' => 1,
        ], TaskFieldErrorCode::TitleInvalid];

        yield 'blank title' => [[
            'title' => ' ',
        ], TaskFieldErrorCode::TitleInvalid];

        yield 'long title' => [[
            'title' => str_repeat('ě', 201),
        ], TaskFieldErrorCode::TitleTooLong];

        yield 'null description' => [[
            'description' => null,
        ], TaskFieldErrorCode::DescriptionInvalid];

        yield 'description with a null byte' => [[
            'description' => "Text\0",
        ], TaskFieldErrorCode::DescriptionInvalid];

        yield 'long description' => [[
            'description' => str_repeat('ě', 10001),
        ], TaskFieldErrorCode::DescriptionTooLong];
    }

    /**
     * Describes malformed and invalid task and series requests.
     *
     * @return iterable<string, array{string, string, string, string, int}>
     */
    public static function invalidRequests(): iterable
    {
        $taskPath = '/tasks/' . self::RESOURCE_UUID;
        $seriesPath = '/task-series/' . self::RESOURCE_UUID;
        $json = 'application/json';
        $badRequest = Response::HTTP_BAD_REQUEST;
        $unsupported = Response::HTTP_UNSUPPORTED_MEDIA_TYPE;

        yield 'non-JSON task' => ['POST', '/tasks', 'text/plain', 'Draft', $unsupported];
        yield 'malformed task JSON' => ['POST', '/tasks', $json, '{', $badRequest];
        yield 'unknown task field' => ['POST', '/tasks', $json, '{"title":"Draft","extra":1}', $badRequest];
        yield 'invalid task series UUID' => [
            'POST', '/tasks', $json, '{"title":"Draft","seriesUuid":"series"}', $badRequest,
        ];

        yield 'non-text task series UUID' => [
            'POST', '/tasks', $json, '{"title":"Draft","seriesUuid":42}', $badRequest,
        ];

        yield 'invalid series filter' => ['GET', '/tasks?seriesUuid=series', $json, '', $badRequest];
        yield 'blank task title' => ['POST', '/tasks', $json, '{"title":"   "}', $badRequest];
        yield 'non-breaking space task title' => ['POST', '/tasks', $json, '{"title":"\u00a0"}', $badRequest];

        $longTitle = json_encode([
            'title' => str_repeat('💡', 201),
        ], JSON_THROW_ON_ERROR);
        $longTaskDescription = json_encode([
            'title' => 'Draft',
            'description' => str_repeat('ě', 10001),
        ], JSON_THROW_ON_ERROR);

        yield 'long title on create' => ['POST', '/tasks', $json, $longTitle, $badRequest];
        yield 'long description on create' => ['POST', '/tasks', $json, $longTaskDescription, $badRequest];
        yield 'invalid task description' => [
            'POST', '/tasks', $json, '{"title":"Draft","description":100}', $badRequest,
        ];

        yield 'empty task update' => ['PATCH', $taskPath, $json, '{}', $badRequest];
        yield 'long title on update' => ['PATCH', $taskPath, $json, $longTitle, $badRequest];
        yield 'long description on update' => ['PATCH', $taskPath, $json, $longTaskDescription, $badRequest];
        yield 'invalid completion flag' => ['PATCH', $taskPath, $json, '{"done":"true"}', $badRequest];
        yield 'non-JSON series' => ['POST', '/task-series', 'text/plain', 'OPS', $unsupported];
        yield 'malformed series JSON' => ['POST', '/task-series', $json, '{', $badRequest];
        yield 'unknown series field' => ['POST', '/task-series', $json, '{"prefix":"OPS","extra":1}', $badRequest];
        yield 'invalid series prefix' => ['POST', '/task-series', $json, '{"prefix":"invalid prefix"}', $badRequest];
        yield 'non-text series prefix' => ['POST', '/task-series', $json, '{"prefix":42}', $badRequest];
        yield 'long series prefix' => ['POST', '/task-series', $json, '{"prefix":"ABCDEFGHIJKLMNOPQ"}', $badRequest];
        yield 'invalid series name' => ['POST', '/task-series', $json, '{"prefix":"OPS","name":" "}', $badRequest];
        yield 'non-text name on create' => ['POST', '/task-series', $json, '{"prefix":"OPS","name":42}', $badRequest];
        yield 'non-text name on rename' => ['PATCH', $seriesPath, $json, '{"name":42}', $badRequest];

        $longSeriesName = str_repeat('💡', 81);

        yield 'long series name on create' => [
            'POST', '/task-series', $json, json_encode([
                'prefix' => 'OPS',
                'name' => $longSeriesName,
            ], JSON_THROW_ON_ERROR), $badRequest,
        ];

        yield 'long series name on rename' => [
            'PATCH', $seriesPath, $json, json_encode([
                'name' => $longSeriesName,
            ], JSON_THROW_ON_ERROR), $badRequest,
        ];

        yield 'empty series rename' => ['PATCH', $seriesPath, $json, '{}', $badRequest];
    }
}
