<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Controller;

use App\Auth\Application\CommandHandler\RegisterUserHandler;
use App\Auth\Domain\Exception\InvalidRegistration;
use App\Auth\Domain\Exception\UsernameAlreadyTaken;
use App\Auth\Presentation\Http\Request\CredentialsRequest;
use App\Auth\Presentation\Http\Response\UserResponse;
use Lexik\Bundle\JWTAuthenticationBundle\Security\Http\Authentication\AuthenticationSuccessHandler;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Exposes account registration over HTTP.
 */
#[Route('/api/auth/register', name: 'api_auth_register', methods: [Request::METHOD_POST], format: 'json')]
#[RateLimit('auth_registration')]
final class RegisterController
{
    /**
     * Creates an account and signs it in through the configured authentication cookie.
     */
    #[OA\Post(summary: 'Register and sign in', tags: ['Authentication'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Credentials'))]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'Account created and signed in.',
        headers: [new OA\Header(header: 'Set-Cookie', ref: '#/components/headers/SessionCookie')],
        content: new OA\JsonContent(ref: '#/components/schemas/User'),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, ref: '#/components/responses/BadRequest')]
    #[OA\Response(
        response: Response::HTTP_CONFLICT,
        description: 'Username already taken.',
        content: new OA\JsonContent(ref: '#/components/schemas/Error'),
    )]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, ref: '#/components/responses/UnsupportedMediaType')]
    #[OA\Response(
        response: Response::HTTP_UNPROCESSABLE_ENTITY,
        description: 'Invalid registration credentials.',
        content: new OA\JsonContent(ref: '#/components/schemas/Error'),
    )]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/AuthRateLimitExceeded')]
    public function __invoke(
        Request $request,
        RegisterUserHandler $registerUser,
        #[Autowire(service: 'lexik_jwt_authentication.handler.authentication_success')]
        AuthenticationSuccessHandler $authentication,
    ): Response {
        try {
            $command = CredentialsRequest::forRegistration($request);
        } catch (HttpException $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        try {
            $user = $registerUser($command);
        } catch (InvalidRegistration $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UsernameAlreadyTaken $exception) {
            return new JsonResponse([
                'message' => $exception->getMessage(),
            ], Response::HTTP_CONFLICT);
        }

        $response = $authentication->handleAuthenticationSuccess($user, data: UserResponse::fromUser($user));
        $response->setStatusCode(Response::HTTP_CREATED);

        return $response;
    }
}
