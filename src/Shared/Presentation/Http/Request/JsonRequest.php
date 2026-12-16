<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Request;

use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * Decodes JSON request bodies with consistent HTTP errors.
 */
final class JsonRequest
{
    /**
     * Checks the request media type and returns the decoded fields.
     *
     * @return array<array-key, mixed>
     */
    public static function read(Request $request, string $unsupportedMessage): array
    {
        if ($request->getContentTypeFormat() !== 'json') {
            throw new UnsupportedMediaTypeHttpException($unsupportedMessage);
        }

        try {
            return $request->toArray();
        } catch (JsonException $exception) {
            throw new BadRequestHttpException('Invalid JSON.', $exception);
        }
    }
}
