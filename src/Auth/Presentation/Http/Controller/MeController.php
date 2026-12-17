<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Controller;

use App\Auth\Domain\Entity\User;
use App\Auth\Presentation\Http\Response\UserResponse;
use App\Shared\Presentation\Http\Attribute\CurrentAccount;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Exposes the current account over HTTP.
 */
#[Route('/api/auth/me', name: 'api_auth_me', methods: [Request::METHOD_GET], format: 'json')]
final class MeController
{
    /**
     * Returns the account associated with the JWT cookie.
     */
    #[OA\Get(summary: 'Get the current account', tags: ['Authentication'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Current account.',
        content: new OA\JsonContent(ref: '#/components/schemas/User'),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    public function __invoke(
        #[CurrentAccount]
        User $user,
    ): JsonResponse {
        return new JsonResponse(UserResponse::fromUser($user));
    }
}
