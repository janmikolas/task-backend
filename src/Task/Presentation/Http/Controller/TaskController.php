<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Task\Domain\Repository\TaskRepository;
use App\Task\Presentation\Http\Request\TaskRequest;
use App\Task\Presentation\Http\Response\TaskResponse;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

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
     * Uses workspace-scoped storage for every action.
     */
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    /**
     * Returns tasks from an accessible workspace in series and number order.
     */
    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'List workspace tasks', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Parameter(
        name: 'seriesUuid',
        description: 'Filter tasks to one workspace series. Omit to list tasks from all series.',
        in: 'query',
        schema: new OA\Schema(type: 'string', format: 'uuid'),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Tasks in the workspace.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function list(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        Request $request,
    ): JsonResponse {
        $tasks = $this->tasks->listForMember($user->persistedId(), $workspaceUuid, TaskRequest::seriesFilter($request));

        if ($tasks === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(array_map(TaskResponse::fromTask(...), $tasks));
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
    public function create(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        Request $request,
        UrlGeneratorInterface $urls,
    ): JsonResponse {
        $fields = TaskRequest::forCreation($request);
        $task = $this->tasks->createForWriter(
            $user->persistedId(),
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
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
    ): JsonResponse {
        $task = $this->tasks->findForMember($user->persistedId(), $workspaceUuid, $taskUuid);

        if ($task === null) {
            throw new NotFoundHttpException();
        }

        return TaskResponse::withVersion($task);
    }

    /**
     * Returns the recorded history of a workspace task.
     */
    #[Route('/{taskUuid}/history', name: 'history', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'Get the history of a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Saved task revisions, newest first.',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/TaskRevision'),
        ),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function history(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
    ): JsonResponse {
        $history = $this->tasks->historyForMember($user->persistedId(), $workspaceUuid, $taskUuid);

        if ($history === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse($history);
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
        description: 'The quoted version of the task the editor read.',
        in: 'header',
        schema: new OA\Schema(type: 'string', example: '"1"'),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Task updated.',
        headers: [new OA\Header(header: 'ETag', ref: '#/components/headers/TaskVersion')],
        content: new OA\JsonContent(ref: '#/components/schemas/Task'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/InvalidTaskPayload')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_PRECONDITION_FAILED, ref: '#/components/responses/TaskVersionConflict')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    public function update(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
        Request $request,
    ): JsonResponse {
        $changes = TaskRequest::forUpdate($request);
        $task = $this->tasks->updateForWriter(
            $user->persistedId(),
            $workspaceUuid,
            $taskUuid,
            $changes,
            TaskRequest::expectedVersion($request),
        );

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
    public function delete(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
    ): Response {
        if (!$this->tasks->deleteForWriter($user->persistedId(), $workspaceUuid, $taskUuid)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
