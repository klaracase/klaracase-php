<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use BackedEnum;
use DateTimeInterface;
use Klaracase\Exception\ValidationException;

/**
 * Turns the typed arguments of the resource methods into query and body values, and runs the checks that need
 * no server: a date format, an order of two bounds, a count. It does not check enum membership or server-owned
 * ranges; the server answers those with a 422.
 *
 * @internal
 */
final class Params
{
    public static function enum(BackedEnum|string|null $value): ?string
    {
        return $value instanceof BackedEnum ? (string) $value->value : $value;
    }

    /**
     * @param list<BackedEnum|string>|null $values
     * @return list<string>|null
     */
    public static function enums(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        return array_map(static fn (BackedEnum|string $v): string => (string) self::enum($v), $values);
    }

    /**
     * A date as `YYYY-MM-DD`. A `DateTimeInterface` is formatted in its own time zone.
     *
     * @throws ValidationException With code `client_validation` when a string is not a real calendar date.
     */
    public static function date(DateTimeInterface|string|null $value, string $name): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw ValidationException::client(sprintf('`%s` must be a date written YYYY-MM-DD, got "%s".', $name, $value));
        }

        return $value;
    }

    /**
     * @throws ValidationException When `$from` is later than `$to`.
     */
    public static function dateOrder(?string $from, ?string $to, string $fromName = 'dateFrom', string $toName = 'dateTo'): void
    {
        if ($from !== null && $to !== null && $from > $to) {
            throw ValidationException::client(sprintf('`%s` (%s) must not be later than `%s` (%s).', $fromName, $from, $toName, $to));
        }
    }

    /**
     * @throws ValidationException When `$from` is greater than `$to`.
     */
    public static function rnOrder(?int $from, ?int $to): void
    {
        if ($from !== null && $to !== null && $from > $to) {
            throw ValidationException::client(sprintf('`rnFrom` (%d) must not be greater than `rnTo` (%d).', $from, $to));
        }
    }

    /**
     * @throws ValidationException When `$value` exceeds `$max` UTF-8 characters.
     */
    public static function maxLength(?string $value, int $max, string $name): void
    {
        if ($value !== null && mb_strlen($value, 'UTF-8') > $max) {
            throw ValidationException::client(sprintf('`%s` must be at most %d characters.', $name, $max));
        }
    }

    /**
     * @param list<string>|null $claims
     * @return list<string>|null
     *
     * @throws ValidationException When `$claims` is empty, holds more than 5 entries, or holds a claim outside 5 to 500 characters.
     */
    public static function passagesFor(?array $claims): ?array
    {
        if ($claims === null) {
            return null;
        }
        $values = array_values($claims);
        if ($values === [] || count($values) > 5) {
            throw ValidationException::client(sprintf('`passagesFor` must hold 1 to 5 claims, got %d.', count($values)));
        }
        foreach ($values as $claim) {
            $trimmed = trim($claim);
            $trimmedLen = mb_strlen($trimmed, 'UTF-8');
            if ($trimmedLen < 5 || mb_strlen($claim, 'UTF-8') > 500) {
                throw ValidationException::client('Each claim in `passagesFor` must be 5 to 500 characters.');
            }
        }

        return $values;
    }
}
