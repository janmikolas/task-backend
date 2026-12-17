<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Entity\TaskSeries;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Covers the numbering format enforced by the default task series.
 */
final class TaskSeriesTest extends TestCase
{
    private const string WORKSPACE_UUID = '00000000-0000-4000-8000-000000000001';

    /**
     * Rejects invalid numbering defaults at the domain boundary.
     */
    #[DataProvider('invalidKeyConfiguration')]
    public function testRejectsInvalidTaskKeyConfiguration(string $prefix, int $digitCount): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Task keys require a prefix and a positive digit count.');

        TaskSeries::createDefault(self::WORKSPACE_UUID, $prefix, $digitCount);
    }

    /** Keeps explicitly configured prefixes and widths for default series. */
    public function testKeepsTheConfiguredNumberingFormat(): void
    {
        $series = TaskSeries::createDefault(self::WORKSPACE_UUID, 'OPS', 3);

        self::assertSame('OPS', $series->prefix);
        self::assertSame(3, $series->digitCount);
    }

    /**
     * Provides invalid values for the two task key settings.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function invalidKeyConfiguration(): iterable
    {
        yield 'blank prefix' => [' ', 1];
        yield 'zero digits' => ['TASK-', 0];
        yield 'negative digits' => ['TASK-', -1];
    }
}
