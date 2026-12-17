<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use App\Task\Application\TaskSeriesUseCases;
use App\Task\Domain\Exception\TaskSeriesPrefixTaken;
use App\Task\Presentation\Http\Request\TaskSeriesRequest;
use App\Task\Presentation\Http\Response\TaskSeriesResponse;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * Exposes the task numbering series of a workspace.
 */
#[AsController]
#[Route(
    '/api/workspaces/{workspaceUuid}/task-series',
    name: 'api_workspace_task_series_',
    requirements: [
        'workspaceUuid' => Requirement::UUID,
        'seriesUuid' => Requirement::UUID,
    ],
    format: 'json',
)]
final readonly class TaskSeriesController
{
    /**
     * Receives the cases for listing and changing task series.
     */
    public function __construct(private TaskSeriesUseCases $series)
    {
    }

    /**
     * Lists the series available to a workspace member.
     */
    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'List workspace task series', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Task series in the workspace.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/TaskSeries')),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    public function list(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
    ): JsonResponse {
        $series = $this->series->list($user->persistedId(), $workspaceUuid);

        if ($series === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(array_map(TaskSeriesResponse::fromSeries(...), $series));
    }

    /**
     * Creates an additional series in the owner's workspace.
     */
    #[Route('', name: 'create', methods: [Request::METHOD_POST])]
    #[OA\Post(summary: 'Create a workspace task series', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CreateTaskSeries'))]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'Task series created.',
        content: new OA\JsonContent(ref: '#/components/schemas/TaskSeries'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The prefix conflicts with a workspace series.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    public function create(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        Request $request,
    ): JsonResponse {
        $fields = TaskSeriesRequest::forCreation($request);

        try {
            $series = $this->series->create(
                $user->persistedId(),
                $workspaceUuid,
                $fields['prefix'],
                $fields['name'],
            );
        } catch (TaskSeriesPrefixTaken $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
            ], Response::HTTP_CONFLICT);
        }

        if ($series === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(TaskSeriesResponse::fromSeries($series), Response::HTTP_CREATED);
    }

    /**
     * Renames an existing series in the owner's workspace.
     */
    #[Route('/{seriesUuid}', name: 'rename', methods: [Request::METHOD_PATCH])]
    #[OA\Patch(summary: 'Rename a workspace task series', tags: ['Tasks'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RenameTaskSeries'))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Task series renamed.',
        content: new OA\JsonContent(ref: '#/components/schemas/TaskSeries'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/TaskNotFound')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    public function rename(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $seriesUuid,
        Request $request,
    ): JsonResponse {
        $series = $this->series->rename(
            $user->persistedId(),
            $workspaceUuid,
            $seriesUuid,
            TaskSeriesRequest::forRename($request),
        );

        if ($series === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(TaskSeriesResponse::fromSeries($series));
    }
}
