<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Controller;

use LogicException;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Defines the API route handled by Symfony's logout firewall.
 */
#[Route('/api/auth/logout', name: 'api_auth_logout', methods: [Request::METHOD_POST], format: 'json')]
final class LogoutController
{
    /**
     * Guards against a missing logout firewall configuration.
     */
    #[OA\Post(summary: 'Sign out', tags: ['Authentication'])]
    #[Security(name: 'sessionCookie')]
    #[OA\Response(
        response: Response::HTTP_NO_CONTENT,
        description: 'Signed out and authentication cookie cleared.',
        headers: [new OA\Header(header: 'Set-Cookie', ref: '#/components/headers/SessionCookie')],
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthorized')]
    public function __invoke(): never
    {
        throw new LogicException('The security firewall must handle logout.');
    }
}
