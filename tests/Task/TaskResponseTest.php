<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Application\Dto\TaskHistoryItem;
use App\Task\Presentation\Http\Response\TaskResponse;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** Covers the public representation of a task revision. */
final class TaskResponseTest extends TestCase
{
    /** Formats the stored timestamp with its offset and preserves boolean changes. */
    public function testRendersTaskHistoryItem(): void
    {
        $changes = [[
            'field' => 'done',
            'before' => false,
            'after' => true,
        ]];
        $item = new TaskHistoryItem(
            2,
            'owner',
            new DateTimeImmutable('2026-12-17T17:04:05.123456+05:30'),
            $changes,
        );

        self::assertSame([
            'version' => 2,
            'author' => 'owner',
            'changedAt' => '2026-12-17T17:04:05+05:30',
            'changes' => $changes,
        ], TaskResponse::fromHistoryItem($item));
    }
}
