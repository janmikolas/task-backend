<?php

declare(strict_types=1);

namespace App\Workspace\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use App\Workspace\Application\QueryHandler\ListWorkspacesHandler;
use App\Workspace\Presentation\Http\Response\WorkspaceResponse;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Lists workspaces available to the authenticated account.
 */
#[Route('/api/workspaces', name: 'api_workspace_list', methods: [Request::METHOD_GET], format: 'json')]
final class ListWorkspacesController
{
    /**
     * Returns workspaces the account belongs to.
     */
    #[OA\Get(summary: 'List the current account’s workspaces', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Workspaces accessible to the current account.',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Workspace'),
        ),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    public function __invoke(
        #[CurrentAccount]
        User $user,
        ListWorkspacesHandler $listWorkspaces,
    ): JsonResponse {
        $workspaces = $listWorkspaces($user->persistedId());

        return new JsonResponse(array_map(WorkspaceResponse::fromWorkspace(...), $workspaces));
    }
}
