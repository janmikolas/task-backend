<?php

declare(strict_types=1);

namespace App\System\Presentation\Http\Controller;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Exposes the endpoint used by the Compose health check.
 */
final class HealthController
{
    /**
     * Confirms that the API can serve requests.
     */
    #[Route('/', name: 'home_health', methods: [Request::METHOD_GET], format: 'json')]
    #[Route('/api/health', name: 'api_health', methods: [Request::METHOD_GET], format: 'json')]
    #[OA\Get(summary: 'Check API health', tags: ['System'])]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'API is ready.',
        content: new OA\JsonContent(
            required: ['status'],
            properties: [new OA\Property(property: 'status', type: 'string', enum: ['ok'])],
            type: 'object',
        ),
    )]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'ok',
        ]);
    }
}
