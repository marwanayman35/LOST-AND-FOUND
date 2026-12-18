<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Holds the application settings loaded from config/app.php.
 * Values are read with "dot" keys, e.g. Config::get('db.host').
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $settings = [];

    /** @param array<string, mixed> $settings */
    public static function load(array $settings): void
    {
        self::$settings = $settings;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$settings;

        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }
}
