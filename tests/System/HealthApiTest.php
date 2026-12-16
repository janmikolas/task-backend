<?php

declare(strict_types=1);

namespace App\Tests\System;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the public URLs for checking API health.
 */
final class HealthApiTest extends WebTestCase
{
    /**
     * Reports a healthy API without requiring an authentication cookie.
     */
    #[TestWith(['/'])]
    #[TestWith(['/api/health'])]
    public function testHealthEndpointIsPublic(string $path): void
    {
        $client = self::createClient();
        $client->request('GET', $path);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);
        self::assertJsonStringEqualsJsonString('{"status":"ok"}', $content);
    }
}
