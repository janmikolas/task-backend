<?php

declare(strict_types=1);

namespace App\Task\Infrastructure\Doctrine\Type;

use DateMalformedStringException;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\DateTimeTzImmutableType;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;

/**
 * Reads PostgreSQL timestamps that retain their fractional seconds and time zone.
 */
final class PostgreSqlDateTimeTzImmutableType extends DateTimeTzImmutableType
{
    /**
     * Converts a timestamp with optional fractional seconds to an immutable date.
     *
     * @param T $value
     *
     * @return (T is null ? null : DateTimeImmutable)
     *
     * @template T
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?DateTimeImmutable
    {
        if ($value === null || $value instanceof DateTimeImmutable) {
            return $value;
        }

        if (!is_string($value)) {
            throw InvalidType::new($value, self::class, ['null', 'string', DateTimeImmutable::class]);
        }

        try {
            return new DateTimeImmutable($value);
        } catch (DateMalformedStringException $exception) {
            throw InvalidFormat::new($value, self::class, 'Y-m-d H:i:s[.u]O', $exception);
        }
    }
}
