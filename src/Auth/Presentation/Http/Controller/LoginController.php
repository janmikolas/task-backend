<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Controller;

use App\Auth\Presentation\Http\Request\CredentialsRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Defines the API route handled by Symfony's JSON login authenticator.
 */
#[Route('/api/auth/login', name: 'api_auth_login', methods: [Request::METHOD_POST])]
final class LoginController
{
    /**
     * Handles requests that the JSON login authenticator does not consume.
     */
    #[OA\Post(summary: 'Sign in', tags: ['Authentication'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Credentials'))]
    #[OA\Response(
        response: Response::HTTP_NO_CONTENT,
        description: 'Signed in.',
        headers: [new OA\Header(header: 'Set-Cookie', ref: '#/components/headers/SessionCookie')],
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/AuthRateLimitExceeded')]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'message' => CredentialsRequest::JSON_REQUIRED,
        ], Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
    }
}
