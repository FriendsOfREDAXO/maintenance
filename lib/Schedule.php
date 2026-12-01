<?php

namespace FriendsOfREDAXO\Maintenance;

use DateTimeImmutable;

use function is_array;

/**
 * Planned lock period of a single area (backend, frontend or one domain).
 *
 * @internal
 *
 * @phpstan-type Entry array{start: string, end: string, started: bool}
 */
final class Schedule
{
    public const FORMAT = 'Y-m-d H:i:s';

    private const EMPTY = ['start' => '', 'end' => '', 'started' => false];

    /**
     * @return Entry
     */
    public static function normalize(mixed $entry): array
    {
        $entry = is_array($entry) ? $entry : [];

        return [
            'start' => (string) ($entry['start'] ?? ''),
            'end' => (string) ($entry['end'] ?? ''),
            'started' => (bool) ($entry['started'] ?? false),
        ];
    }

    /**
     * Applies a reached start or end time to the lock state.
     *
     * @param Entry $entry
     * @return array{Entry, bool} Entry and lock state after applying
     */
    public static function advance(array $entry, bool $locked, int $now): array
    {
        $start = '' === $entry['start'] ? false : strtotime($entry['start']);
        $end = '' === $entry['end'] ? false : strtotime($entry['end']);

        if (false !== $end && $now >= $end) {
            return [self::EMPTY, false];
        }

        // An end without start only limits a manual lock
        if ('' === $entry['start'] && !$locked) {
            return [self::EMPTY, false];
        }

        if ($entry['started']) {
            // Unlocked manually during the period
            return $locked ? [$entry, true] : [self::EMPTY, false];
        }

        if (false !== $start && $now >= $start) {
            $entry['started'] = true;
            return [$entry, true];
        }

        return [$entry, $locked];
    }

    /**
     * Merges submitted form values into the existing entry.
     *
     * @param Entry $old
     * @return array{Entry, bool}
     */
    public static function submit(array $old, string $start, string $end, bool $locked): array
    {
        $started = $old['started'] && self::toInput($old['start']) === self::toInput($start);

        if (!$locked && ($started || '' === $start)) {
            return [self::EMPTY, false];
        }

        return [['start' => $start, 'end' => $end, 'started' => $started], $locked];
    }

    /**
     * Converts a datetime-local value to the storage format, null if it is invalid.
     */
    public static function fromInput(string $value): ?string
    {
        if ('' === $value) {
            return '';
        }

        foreach (['!Y-m-d\TH:i', '!Y-m-d\TH:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if (false !== $date && (false === $errors || 0 === $errors['warning_count'])) {
                return $date->format(self::FORMAT);
            }
        }

        return null;
    }

    /**
     * Converts a stored value to the datetime-local format.
     */
    public static function toInput(string $value): string
    {
        $time = '' === $value ? false : strtotime($value);

        return false === $time ? '' : date('Y-m-d\TH:i', $time);
    }
}
