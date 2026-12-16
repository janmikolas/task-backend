<?php

declare(strict_types=1);

namespace App\Workspace\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use App\Workspace\Presentation\Http\Request\WorkspaceMemberRequest;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Manages membership and its permissions in an owned workspace.
 */
#[AsController]
#[Route(
    '/api/workspaces/{workspaceUuid}/members',
    name: 'api_workspace_members_',
    requirements: [
        'workspaceUuid' => Requirement::UUID,
        'username' => '[a-zA-Z0-9._-]{3,30}',
    ],
    format: 'json',
)]
final readonly class WorkspaceMembersController
{
    /**
     * Uses workspace-scoped storage to enforce ownership for membership changes.
     */
    public function __construct(private WorkspaceRepository $workspaces)
    {
    }

    /**
     * Lists the owner and everyone they have added to their workspace.
     */
    #[Route('', name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Get(summary: 'List members of an owned workspace', tags: ['Workspaces'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Workspace members.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/WorkspaceMember')),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, ref: '#/components/responses/WorkspaceMemberNotFound')]
    public function list(
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
    ): JsonResponse {
        $members = $this->workspaces->listMembersForOwner($user->persistedId(), $workspaceUuid);

        if ($members === null) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse($members);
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
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $username,
        Request $request,
    ): Response {
        $role = WorkspaceMemberRequest::forAddition($request);

        if (!$this->workspaces->addMemberForOwner($user->persistedId(), $workspaceUuid, $username, $role)) {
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
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $username,
        Request $request,
    ): Response {
        $role = WorkspaceMemberRequest::role($request);

        if (!$this->workspaces->updateMemberRoleForOwner($user->persistedId(), $workspaceUuid, $username, $role)) {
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
        #[CurrentUser]
        User $user,
        string $workspaceUuid,
        string $username,
    ): Response {
        if (!$this->workspaces->removeMemberForOwner($user->persistedId(), $workspaceUuid, $username)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
