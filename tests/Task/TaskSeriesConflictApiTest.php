<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks recovery after a rejected series creation.
 */
final class TaskSeriesConflictApiTest extends ApiTestCase
{
    /**
     * Allows a subsequent write after rejecting a duplicate series prefix.
     */
    public function testOwnerCanRetryAfterAPrefixConflict(): void
    {
        $this->register('series-retry-owner');
        $seriesPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/task-series';

        $this->client->jsonRequest('POST', $seriesPath, [
            'prefix' => 'OPS',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $this->client->jsonRequest('POST', $seriesPath, [
            'prefix' => 'ops-',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);

        $this->client->jsonRequest('POST', $seriesPath, [
            'prefix' => 'LOGS',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertSame('LOGS-', $this->responseJson()['prefix']);
    }
}
