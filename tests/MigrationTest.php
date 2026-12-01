<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class MigrationTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideMigration')]
    public function testMigration(array $config, array $expected): void
    {
        RexAddonStub::$config = $config;

        $this->migrate();
        self::assertSame($expected, RexAddonStub::$config);

        $this->migrate();
        self::assertSame($expected, RexAddonStub::$config, 'must be idempotent');
    }

    public static function provideMigration(): iterable
    {
        $start = '2099-01-01 00:00:00';
        $end = '2099-01-02 00:00:00';

        yield 'new installation' => [[], []];
        yield 'all domains locked' => [['all_domains_locked' => true], ['block_frontend' => 1]];
        yield 'future plan' => [['scheduled_start' => $start, 'scheduled_end' => $end], []];
        yield 'running plan keeps the lock' => [
            ['block_frontend' => 1, 'scheduled_start' => '2020-01-01 00:00:00', 'scheduled_end' => $end],
            ['block_frontend' => 1],
        ];
        yield 'all domains locked with plan' => [
            ['all_domains_locked' => true, 'scheduled_start' => '2020-01-01 00:00:00', 'scheduled_end' => $end],
            ['block_frontend' => 1],
        ];
        yield 'plan without start' => [['block_frontend' => 1, 'scheduled_end' => $end], ['block_frontend' => 1]];
        yield 'texts' => [
            ['maintenance_text_de' => 'DE', 'maintenance_text_en' => 'EN'],
            ['maintenance_text_de' => 'DE', 'maintenance_text_en' => 'EN', 'maintenance_frontend_text' => 'DE / EN'],
        ];
        yield 'one text' => [
            ['maintenance_text_de' => '', 'maintenance_text_en' => 'EN'],
            ['maintenance_text_de' => '', 'maintenance_text_en' => 'EN', 'maintenance_frontend_text' => 'EN'],
        ];
        yield 'whitelists' => [['allowed_domains' => 'a.de', 'allowed_yrewrite_domains' => 'b.de'], []];
    }

    private function migrate(): void
    {
        require __DIR__ . '/../migration.php';
    }
}
