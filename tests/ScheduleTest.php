<?php

use FriendsOfREDAXO\Maintenance\Schedule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ScheduleTest extends TestCase
{
    private const NOW = '2026-12-12 03:00:00';
    private const BEFORE = '2026-12-12 02:00:00';
    private const JUST_BEFORE = '2026-12-12 02:30:00';
    private const AFTER = '2026-12-12 06:00:00';
    private const EMPTY = ['start' => '', 'end' => '', 'started' => false];

    /**
     * @param array{start: string, end: string, started: bool} $entry
     * @param array{start: string, end: string, started: bool} $expectedEntry
     */
    #[DataProvider('provideAdvance')]
    public function testAdvance(array $entry, bool $locked, array $expectedEntry, bool $expectedLocked): void
    {
        self::assertSame([$expectedEntry, $expectedLocked], Schedule::advance($entry, $locked, (int) strtotime(self::NOW)));
    }

    public static function provideAdvance(): iterable
    {
        yield 'before start' => [self::entry(self::AFTER), false, self::entry(self::AFTER), false];
        yield 'start reached' => [self::entry(self::BEFORE, self::AFTER), false, self::entry(self::BEFORE, self::AFTER, true), true];
        yield 'during' => [self::entry(self::BEFORE, self::AFTER, true), true, self::entry(self::BEFORE, self::AFTER, true), true];
        yield 'unlocked manually' => [self::entry(self::BEFORE, self::AFTER, true), false, self::EMPTY, false];
        yield 'end reached' => [self::entry(self::BEFORE, self::JUST_BEFORE, true), true, self::EMPTY, false];
        yield 'missed completely' => [self::entry(self::BEFORE, self::JUST_BEFORE), false, self::EMPTY, false];
        yield 'start only' => [self::entry(self::BEFORE, '', true), true, self::entry(self::BEFORE, '', true), true];
        yield 'end only, before' => [self::entry('', self::AFTER), true, self::entry('', self::AFTER), true];
        yield 'end only, reached' => [self::entry('', self::JUST_BEFORE), true, self::EMPTY, false];
        yield 'end only, unlocked' => [self::entry('', self::AFTER), false, self::EMPTY, false];
        yield 'locked without plan' => [self::EMPTY, true, self::EMPTY, true];
    }

    public function testSubmit(): void
    {
        $running = self::entry(self::BEFORE, self::AFTER, true);

        self::assertSame([self::EMPTY, false], Schedule::submit($running, self::BEFORE, self::AFTER, false));
        self::assertSame([self::EMPTY, false], Schedule::submit(self::entry('', self::AFTER), '', self::AFTER, false));
        self::assertSame([$running, true], Schedule::submit($running, self::BEFORE, self::AFTER, true));
        self::assertSame([self::entry(self::AFTER), false], Schedule::submit($running, self::AFTER, '', false));
    }

    #[DataProvider('provideFromInput')]
    public function testFromInput(string $value, ?string $expected): void
    {
        self::assertSame($expected, Schedule::fromInput($value));
    }

    public static function provideFromInput(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'minutes' => ['2026-12-12T02:00', self::BEFORE];
        yield 'seconds' => ['2026-12-12T02:00:00', self::BEFORE];
        yield 'impossible date' => ['2026-02-31T02:00', null];
        yield 'garbage' => ['x', null];
    }

    /**
     * @return array{start: string, end: string, started: bool}
     */
    private static function entry(string $start, string $end = '', bool $started = false): array
    {
        return ['start' => $start, 'end' => $end, 'started' => $started];
    }
}
