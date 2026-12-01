<?php

use FriendsOfREDAXO\Maintenance\DomainNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DomainNamesTest extends TestCase
{
    /**
     * @param array<int, string> $old
     * @param array<int, string> $new
     * @param array<string, bool> $values
     * @param array<string, bool> $expected
     */
    #[DataProvider('provideMove')]
    public function testMove(array $old, array $new, array $values, array $expected): void
    {
        self::assertEquals($expected, DomainNames::move($old, $new, $values));
    }

    public static function provideMove(): iterable
    {
        yield 'first run' => [[], [1 => 'a.de'], ['a.de' => true], ['a.de' => true]];
        yield 'unchanged' => [[1 => 'a.de'], [1 => 'a.de'], ['a.de' => true], ['a.de' => true]];
        yield 'renamed' => [[1 => 'a.de'], [1 => 'b.de'], ['a.de' => true], ['b.de' => true]];
        yield 'swapped' => [[1 => 'a.de', 2 => 'b.de'], [1 => 'b.de', 2 => 'a.de'], ['a.de' => true, 'b.de' => false], ['b.de' => true, 'a.de' => false]];
        yield 'renamed without lock' => [[1 => 'a.de'], [1 => 'b.de'], [], []];
        yield 'renamed to the name of a deleted domain' => [[1 => 'a.de'], [1 => 'b.de'], ['a.de' => true, 'b.de' => false], ['b.de' => true]];
        yield 'renamed without lock to the name of a deleted domain' => [[1 => 'a.de'], [1 => 'b.de'], ['b.de' => true], []];
        yield 'added' => [[1 => 'a.de'], [1 => 'a.de', 2 => 'b.de'], ['a.de' => true], ['a.de' => true]];
        yield 'deleted' => [[1 => 'a.de', 2 => 'b.de'], [1 => 'a.de'], ['b.de' => true], ['b.de' => true]];
    }
}
