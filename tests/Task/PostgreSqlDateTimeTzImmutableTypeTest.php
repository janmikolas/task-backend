<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Infrastructure\Doctrine\Type\PostgreSqlDateTimeTzImmutableType;
use DateMalformedStringException;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Checks timestamp conversion from PostgreSQL values. */
final class PostgreSqlDateTimeTzImmutableTypeTest extends TestCase
{
    /** Keeps null and immutable values from the driver. */
    #[DataProvider('unchangedValues')]
    public function testKeepsNullAndImmutableValues(?DateTimeImmutable $value): void
    {
        $type = new PostgreSqlDateTimeTzImmutableType();

        self::assertSame($value, $type->convertToPHPValue($value, new PostgreSQLPlatform()));
    }

    /** Preserves fractional seconds and UTC offset when parsing. */
    public function testParsesTimestampWithFractionalSecondsAndOffset(): void
    {
        $type = new PostgreSqlDateTimeTzImmutableType();
        $platform = new PostgreSQLPlatform();

        self::assertSame(
            '2026-12-17 10:11:12.123456+05:30',
            $type->convertToPHPValue('2026-12-17 10:11:12.123456+05:30', $platform)->format('Y-m-d H:i:s.uP'),
        );
    }

    /** Invalid non-string values raise the Doctrine type error. */
    public function testRejectsUnsupportedType(): void
    {
        $this->expectException(InvalidType::class);

        new PostgreSqlDateTimeTzImmutableType()->convertToPHPValue(42, new PostgreSQLPlatform());
    }

    /** Invalid timestamp strings retain the parser failure as the cause. */
    public function testWrapsMalformedTimestamp(): void
    {
        try {
            new PostgreSqlDateTimeTzImmutableType()->convertToPHPValue('not a timestamp', new PostgreSQLPlatform());
        } catch (InvalidFormat $exception) {
            self::assertInstanceOf(DateMalformedStringException::class, $exception->getPrevious());

            return;
        }

        self::fail('A malformed timestamp was accepted.');
    }

    /**
     * Supplies values that already have the expected PHP type.
     *
     * @return iterable<string, array{?DateTimeImmutable}>
     */
    public static function unchangedValues(): iterable
    {
        yield 'null' => [null];
        yield 'immutable date' => [new DateTimeImmutable('2026-12-17 10:11:12.123456+05:30')];
    }
}
