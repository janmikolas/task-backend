<?php

declare(strict_types=1);

namespace App\System\Presentation\Http\Controller;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Throwable;

/**
 * Renders HTTP errors from Symfony as JSON.
 */
#[AsController]
final class ErrorController
{
    /**
     * Keeps the HTTP status and headers from the original exception.
     */
    public function __invoke(Throwable $exception): JsonResponse
    {
        $error = FlattenException::createFromThrowable($exception);
        $status = $error->getStatusCode();

        return new JsonResponse([
            'message' => Response::$statusTexts[$status] ?? 'Request failed.',
        ], $status, $error->getHeaders());
    }
}
