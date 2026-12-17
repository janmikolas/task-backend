<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use App\Shared\Presentation\Http\Pagination;
use App\Task\Application\QueryHandler\ListTaskHistoryHandler;
use App\Task\Application\QueryHandler\ListTasksHandler;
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

/** Serves bounded lists of tasks and revisions within a workspace. */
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
final readonly class TaskListController
{
    /** Receives the shared HTTP pagination settings. */
    public function __construct(private Pagination $pagination)
    {
    }

    /** Returns workspace tasks in stable series and task-number order. */
    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'List workspace tasks', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Parameter(
        name: 'seriesUuid',
        description: 'Filter tasks to one workspace series. Omit to list tasks from all series.',
        in: 'query',
        schema: new OA\Schema(type: 'string', format: 'uuid'),
    )]
    #[OA\Parameter(ref: '#/components/parameters/PageOffset')]
    #[OA\Parameter(ref: '#/components/parameters/PageNumber')]
    #[OA\Parameter(ref: '#/components/parameters/PageLimit')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'A page of tasks in the workspace.',
        headers: [new OA\Header(header: 'Link', ref: '#/components/headers/PageLinks')],
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function list(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        Request $request,
        ListTasksHandler $listTasks,
    ): JsonResponse {
        [$offset, $limit] = $this->pagination->parameters($request);
        $series = TaskRequest::seriesFilter($request);
        $tasks = $listTasks($user->persistedId(), $workspaceUuid, $offset, $limit, $series);

        if ($tasks === null) {
            throw new NotFoundHttpException();
        }

        $links = $this->pagination->links($request, $offset, $limit, $tasks['hasMore'], [
            'seriesUuid' => $series,
        ]);

        return new JsonResponse(array_map(
            TaskResponse::fromTask(...),
            $tasks['items'],
        ), headers: $links);
    }

    /** Returns one page of a task's revisions, newest version first. */
    #[Route('/{taskUuid}/history', name: 'history', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'Get the history of a workspace task', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Parameter(ref: '#/components/parameters/PageOffset')]
    #[OA\Parameter(ref: '#/components/parameters/PageNumber')]
    #[OA\Parameter(ref: '#/components/parameters/PageLimit')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'A page of saved task revisions, newest first.',
        headers: [new OA\Header(header: 'Link', ref: '#/components/headers/PageLinks')],
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/TaskRevision')),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function history(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $taskUuid,
        Request $request,
        ListTaskHistoryHandler $listHistory,
    ): JsonResponse {
        [$offset, $limit] = $this->pagination->parameters($request);
        $history = $listHistory($user->persistedId(), $workspaceUuid, $taskUuid, $offset, $limit);

        if ($history === null) {
            throw new NotFoundHttpException();
        }

        $links = $this->pagination->links($request, $offset, $limit, $history['hasMore']);

        return new JsonResponse(array_map(TaskResponse::fromHistoryItem(...), $history['items']), headers: $links);
    }
}
