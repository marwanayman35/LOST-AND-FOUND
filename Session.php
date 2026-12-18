<?php

declare(strict_types=1);

namespace App\Core;

/**
 * A small wrapper around $_SESSION, plus "flash" messages (shown once, on the next page).
 * Each flash message is [type, message]; the layout shows and removes them.
 */
final class Session
{
    private const FLASH_KEY = 'flash';

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'path'     => '/',
            'httponly' => true,          // JavaScript cannot read the session cookie
            'samesite' => 'Lax',         // the cookie is not sent with forms from other websites
            'secure'   => self::isHttps(),
        ]);
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Give the session a new id (after login), so an old stolen id becomes useless. */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Remove all session data but keep the session open (used by logout). */
    public static function clear(): void
    {
        $_SESSION = [];
        self::regenerate();
    }

    /** Save a message for the next page. $type is 'success', 'error' or 'info'. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Give back all saved messages and delete them.
     *
     * @return list<array{type: string, message: string}>
     */
    public static function pullFlashes(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);
        return $messages;
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? null) == 443;
    }
}
