<?php

declare(strict_types=1);

namespace App\Workspace\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use App\Shared\Presentation\Http\Pagination;
use App\Workspace\Application\Command\RemoveWorkspaceMemberCommand;
use App\Workspace\Application\CommandHandler\AddWorkspaceMemberHandler;
use App\Workspace\Application\CommandHandler\ChangeWorkspaceMemberRoleHandler;
use App\Workspace\Application\CommandHandler\RemoveWorkspaceMemberHandler;
use App\Workspace\Application\QueryHandler\ListWorkspaceMembersHandler;
use App\Workspace\Presentation\Http\Request\WorkspaceMemberRequest;
use App\Workspace\Presentation\Http\Response\WorkspaceResponse;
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
 * Manages membership and its permissions in an owned workspace.
 */
#[AsController]
#[Route(
    '/api/workspaces/{workspaceUuid}/members',
    name: 'api_workspace_members_',
    requirements: [
        'workspaceUuid' => Requirement::UUID,
        'username' => WorkspaceMemberRequest::USERNAME_PATTERN,
    ],
    format: 'json',
)]
final readonly class WorkspaceMembersController
{
    /**
     * Receives the members query and its pagination adapter.
     */
    public function __construct(
        private ListWorkspaceMembersHandler $listMembers,
        private Pagination $pagination,
    ) {
    }

    /**
     * Lists workspace members with the owner first and other accounts in username order.
     */
    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'List members of an owned workspace', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Parameter(ref: '#/components/parameters/PageOffset')]
    #[OA\Parameter(ref: '#/components/parameters/PageNumber')]
    #[OA\Parameter(ref: '#/components/parameters/PageLimit')]
    #[OA\Parameter(
        name: 'username',
        description: 'Filter the member list to one exact registered username.',
        in: 'query',
        schema: new OA\Schema(type: 'string', pattern: '^' . WorkspaceMemberRequest::USERNAME_PATTERN . '$'),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'A page of workspace members.',
        headers: [new OA\Header(header: 'Link', ref: '#/components/headers/PageLinks')],
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/WorkspaceMember')),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/WorkspaceMemberNotFound')]
    public function list(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        Request $request,
    ): JsonResponse {
        [$offset, $limit] = $this->pagination->parameters($request);
        $username = WorkspaceMemberRequest::usernameFilter($request);
        $page = ($this->listMembers)(
            $user->persistedId(),
            $workspaceUuid,
            $offset,
            $limit,
            $username,
        );

        if ($page === null) {
            throw new NotFoundHttpException();
        }

        $links = $this->pagination->links($request, $offset, $limit, $page['hasMore'], [
            'username' => $username,
        ]);

        return new JsonResponse(array_map(WorkspaceResponse::fromMember(...), $page['members']), headers: $links);
    }

    /**
     * Adds an existing account to the authenticated owner's workspace.
     */
    #[Route('/{username}', name: 'add', methods: [Request::METHOD_PUT])]
    #[OA\Put(summary: 'Add a registered account to a workspace', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(content: new OA\JsonContent(ref: '#/components/schemas/WorkspaceMemberRoleInput'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The account is a member of the workspace.')]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/WorkspaceMemberNotFound')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    public function add(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $username,
        Request $request,
        AddWorkspaceMemberHandler $addMember,
    ): Response {
        $command = WorkspaceMemberRequest::forAddition($request, $user->persistedId(), $workspaceUuid, $username);

        if (!$addMember($command)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Changes the role of an existing member of the authenticated owner's workspace.
     */
    #[Route('/{username}', name: 'update_role', methods: [Request::METHOD_PATCH])]
    #[OA\Patch(summary: 'Change a workspace member’s role', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WorkspaceMemberRoleInput'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Membership role updated.')]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/WorkspaceMemberNotFound')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    public function updateRole(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $username,
        Request $request,
        ChangeWorkspaceMemberRoleHandler $changeMemberRole,
    ): Response {
        $command = WorkspaceMemberRequest::forRoleChange($request, $user->persistedId(), $workspaceUuid, $username);

        if (!$changeMemberRole($command)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Revokes a member's access to the authenticated owner's workspace.
     */
    #[Route('/{username}', name: 'remove', methods: [Request::METHOD_DELETE])]
    #[OA\Delete(summary: 'Revoke a member’s workspace access', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Membership removed.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/WorkspaceMemberNotFound')]
    public function remove(
        #[CurrentAccount]
        User $user,
        string $workspaceUuid,
        string $username,
        RemoveWorkspaceMemberHandler $removeMember,
    ): Response {
        $command = new RemoveWorkspaceMemberCommand($user->persistedId(), $workspaceUuid, $username);

        if (!$removeMember($command)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
