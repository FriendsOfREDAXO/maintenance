<?php

/**
 * Config-only replacement for rex_addon, so that the tests run without REDAXO.
 */
final class RexAddonStub
{
    /** @var array<string, mixed> */
    public static array $config = [];

    public static function get(string $name): self
    {
        return new self();
    }

    public function getConfig(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    public function hasConfig(string $key): bool
    {
        return isset(self::$config[$key]);
    }

    public function setConfig(string $key, mixed $value): void
    {
        self::$config[$key] = $value;
    }

    public function removeConfig(string $key): void
    {
        unset(self::$config[$key]);
    }
}
