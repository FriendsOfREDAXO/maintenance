<?php

use FriendsOfREDAXO\Maintenance\Maintenance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class IpTest extends TestCase
{
    #[DataProvider('provideIps')]
    public function testIsIpInCidr(string $ip, string $cidr, bool $expected): void
    {
        $method = new ReflectionMethod(Maintenance::class, 'isIpInCidr');

        self::assertSame($expected, $method->invoke(null, $ip, $cidr));
    }

    public static function provideIps(): iterable
    {
        yield 'same ip' => ['1.2.3.4', '1.2.3.4', true];
        yield 'in range' => ['1.2.3.9', '1.2.3.0/24', true];
        yield 'out of range' => ['1.2.4.9', '1.2.3.0/24', false];
        yield 'everything' => ['8.8.8.8', '0.0.0.0/0', true];
        yield 'missing prefix' => ['8.8.8.8', '1.2.3.4/', false];
        yield 'invalid prefix' => ['8.8.8.8', '1.2.3.4/abc', false];
        yield 'ipv6 in range' => ['2001:db8::1', '2001:db8::/32', true];
        yield 'ipv6 out of range' => ['2001:db9::1', '2001:db8::/32', false];
        yield 'ipv4 in ipv6 range' => ['8.8.8.8', '2001:db8::/32', false];
        yield 'ipv6 in ipv4 range' => ['::1', '10.0.0.0/8', false];
    }
}
