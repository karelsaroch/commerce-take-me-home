<?php

declare(strict_types=1);

namespace App\Upstream;

use DateTimeImmutable;
use DateTimeInterface;

/** Typed reads from a decoded upstream JSON answer. Anything unexpected throws InvalidPayload. */
final class Payload
{
    /** @return array<mixed> */
    public static function object(mixed $value, string $what): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new InvalidPayload(sprintf('%s is not an object.', $what));
        }

        return $value;
    }

    /** @return list<mixed> */
    public static function list(mixed $value, string $what): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidPayload(sprintf('%s is not a list.', $what));
        }

        return $value;
    }

    /** @param array<mixed> $object */
    public static function string(array $object, string $key): string
    {
        $value = $object[$key] ?? null;
        if (!is_string($value)) {
            throw new InvalidPayload(sprintf('"%s" is not a string.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $object */
    public static function nullableString(array $object, string $key): ?string
    {
        return ($object[$key] ?? null) === null ? null : self::string($object, $key);
    }

    /** @param array<mixed> $object */
    public static function int(array $object, string $key): int
    {
        $value = $object[$key] ?? null;
        if (!is_int($value)) {
            throw new InvalidPayload(sprintf('"%s" is not an integer.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $object */
    public static function nullableInt(array $object, string $key): ?int
    {
        return ($object[$key] ?? null) === null ? null : self::int($object, $key);
    }

    /**
     * @param array<mixed> $object
     *
     * @return list<string>
     */
    public static function stringList(array $object, string $key): array
    {
        $strings = [];
        foreach (self::list($object[$key] ?? null, sprintf('"%s"', $key)) as $item) {
            if (!is_string($item)) {
                throw new InvalidPayload(sprintf('"%s" contains a non-string.', $key));
            }
            $strings[] = $item;
        }

        return $strings;
    }

    /**
     * RFC 3339, as both contracts define date-time.
     *
     * @param array<mixed> $object
     */
    public static function dateTime(array $object, string $key): DateTimeImmutable
    {
        $value = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339, self::string($object, $key));
        if ($value === false) {
            throw new InvalidPayload(sprintf('"%s" is not an RFC 3339 date-time.', $key));
        }

        return $value;
    }
}
