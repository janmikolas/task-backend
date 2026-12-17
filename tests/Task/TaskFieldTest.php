<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Exception\InvalidTaskField;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskSeriesName;
use App\Task\Domain\ValueObject\TaskTitle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the write rules without a transport or database.
 */
final class TaskFieldTest extends TestCase
{
    /**
     * Accepts values at their documented limits after applying field normalization.
     */
    public function testAcceptsValuesAtTheirLimits(): void
    {
        $title = str_repeat('💡', 200);
        $description = str_repeat('ě', 10000);
        $name = str_repeat('💡', 80);
        $code = 'ABCDEFGHIJKLMNOP';

        self::assertSame($title, new TaskTitle(" {$title} ")->value);
        self::assertSame($description, new TaskDescription("\u{FEFF}\n{$description}\u{00A0}\t")->value);
        self::assertSame('', new TaskDescription("\r\n\u{2003} ")->value);
        self::assertSame("\u{0085}Note\u{0085}", new TaskDescription(" \u{0085}Note\u{0085} ")->value);
        self::assertSame($name, new TaskSeriesName(" {$name} ")->value);
        self::assertSame($code . '-', new TaskSeriesPrefix(" {$code} ")->value());
    }

    /**
     * Rejects invalid values before they can be used in a write.
     *
     * @param class-string<TaskTitle|TaskDescription|TaskSeriesPrefix|TaskSeriesName> $field
     */
    #[DataProvider('invalidFields')]
    public function testRejectsInvalidValues(string $field, string $value): void
    {
        $this->expectException(InvalidTaskField::class);

        new $field($value);
    }

    /**
     * Supplies values beyond the allowed lengths and a visually empty title.
     *
     * @return iterable<string, array{class-string<TaskTitle|TaskDescription|TaskSeriesPrefix|TaskSeriesName>, string}>
     */
    public static function invalidFields(): iterable
    {
        yield 'blank title' => [TaskTitle::class, "\u{00a0}"];
        yield 'title over limit' => [TaskTitle::class, str_repeat('💡', 201)];
        yield 'description over limit' => [TaskDescription::class, str_repeat('ě', 10001)];
        yield 'description with a null byte' => [TaskDescription::class, "Notes\0"];
        yield 'series code over limit' => [TaskSeriesPrefix::class, 'ABCDEFGHIJKLMNOPQ'];
        yield 'series name over limit' => [TaskSeriesName::class, str_repeat('💡', 81)];
    }
}
