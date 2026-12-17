<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use App\Task\Application\CommandHandler\CreateTaskHandler;
use App\Task\Application\CommandHandler\DeleteTaskHandler;
use App\Task\Application\CommandHandler\UpdateTaskHandler;
use App\Task\Application\Exception\TaskVersionRequired;
use App\Task\Application\Query\TaskQueries;
use App\Task\Presentation\Http\Request\TaskRequest;
use App\Task\Presentation\Http\Response\TaskResponse;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Exposes tasks within the current account's workspace.
 */
#[AsController]
#[Route(
    '/api/workspaces/{workspaceUuid}/tasks',
    name: 'api_workspace_tasks_',
    requirements: [
        'workspaceUuid' => TaskRequest::RESOURCE_UUID_PATTERN,
        'taskUuid' => TaskRequest::RESOURCE_UUID_PATTERN,
    ],
    format: 'json',
)]
final readonly class TaskController
{
    /**
     * Receives the use case for reading an individual task.
     */
    public function __construct(
        private TaskQueries $tasks,
    ) {
    }

    /**
     * Creates a task with the next key from its selected or default series.
     */
    #[Route('', name: 'create', methods: [Request::METHOD_POST])]
    #[OA\Post(summary: 'Create a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CreateTask'))]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'Task created.',
        headers: [new OA\Header(
            header: 'Location',
            description: 'URI of the newly created task.',
            schema: new OA\Schema(type: 'string', format: 'uri-reference'),
        )],
        content: new OA\JsonContent(ref: '#/components/schemas/Task'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/InvalidTaskPayload')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/RateLimitExceeded')]
    public function create(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        Request $request,
        UrlGeneratorInterface $urls,
        CreateTaskHandler $createTask,
        #[Autowire(service: 'limiter.task_creation')]
        RateLimiterFactoryInterface $taskCreationLimiter,
    ): JsonResponse {
        $userId = $user->persistedId();
        self::enforceRateLimit($taskCreationLimiter, $userId);

        $fields = TaskRequest::forCreation($request);
        $task = $createTask(
            $userId,
            $workspaceUuid,
            $fields['title'],
            $fields['description'],
            $fields['seriesUuid'],
        );

        if ($task === null) {
            throw new NotFoundHttpException();
        }

        $location = $urls->generate('api_workspace_tasks_get', [
            'workspaceUuid' => $workspaceUuid,
            'taskUuid' => $task->uuid,
        ]);

        return new JsonResponse(TaskResponse::fromTask($task), Response::HTTP_CREATED, [
            'Location' => $location,
        ]);
    }

    /**
     * Returns a task from an accessible workspace.
     */
    #[Route('/{taskUuid}', name: 'get', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'Get a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Task details.',
        headers: [new OA\Header(header: 'ETag', ref: '#/components/headers/TaskVersion')],
        content: new OA\JsonContent(ref: '#/components/schemas/Task'),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function get(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
    ): JsonResponse {
        $task = $this->tasks->get($user->persistedId(), $workspaceUuid, $taskUuid);

        if ($task === null) {
            throw new NotFoundHttpException();
        }

        return TaskResponse::withVersion($task);
    }

    /**
     * Updates selected task fields, including moving the task between open and done.
     */
    #[Route('/{taskUuid}', name: 'update', methods: [Request::METHOD_PATCH])]
    #[OA\Patch(summary: 'Update a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UpdateTask'))]
    #[OA\Parameter(
        name: 'If-Match',
        description: 'Send the quoted version from the task ETag. Required when updating the title or description.',
        in: 'header',
        schema: new OA\Schema(type: 'string', example: '"1"'),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Task after the update. An older version is accepted if all supplied values already match.',
        headers: [new OA\Header(header: 'ETag', ref: '#/components/headers/TaskVersion')],
        content: new OA\JsonContent(ref: '#/components/schemas/Task'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/InvalidTaskPayload')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_PRECONDITION_FAILED, ref: '#/components/responses/TaskVersionConflict')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    #[OA\Response(response: Response::HTTP_PRECONDITION_REQUIRED, ref: '#/components/responses/TaskVersionRequired')]
    public function update(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
        Request $request,
        UpdateTaskHandler $updateTask,
    ): JsonResponse {
        $changes = TaskRequest::forUpdate($request);
        $expectedVersion = TaskRequest::expectedVersion($request);

        try {
            $task = $updateTask($user->persistedId(), $workspaceUuid, $taskUuid, $changes, $expectedVersion);
        } catch (TaskVersionRequired) {
            return new JsonResponse([
                'message' => 'Send the current task ETag in If-Match when updating the title or description.',
            ], Response::HTTP_PRECONDITION_REQUIRED, [
                'Cache-Control' => 'no-store',
            ]);
        }

        if ($task === null) {
            throw new NotFoundHttpException();
        }

        return TaskResponse::withVersion($task);
    }

    /**
     * Deletes a task belonging to an accessible workspace.
     */
    #[Route('/{taskUuid}', name: 'delete', methods: [Request::METHOD_DELETE])]
    #[OA\Delete(summary: 'Delete a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Task deleted.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/RateLimitExceeded')]
    public function delete(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
        DeleteTaskHandler $deleteTask,
        #[Autowire(service: 'limiter.task_deletion')]
        RateLimiterFactoryInterface $taskDeletionLimiter,
    ): Response {
        $userId = $user->persistedId();
        self::enforceRateLimit($taskDeletionLimiter, $userId);

        if (!$deleteTask($userId, $workspaceUuid, $taskUuid)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /** Checks the account's limit before mutating tasks and sends Retry-After if exhausted. */
    private static function enforceRateLimit(RateLimiterFactoryInterface $limiter, int $userId): void
    {
        $limit = $limiter->create((string) $userId)->consume();

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }
}
