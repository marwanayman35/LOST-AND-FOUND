<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Who is logged in, and with which role.
 *
 * Roles:
 *   guest   - a visitor who is not logged in
 *   student - a registered user
 *   admin   - can verify/reject items and manage users and settings
 *
 * The user is kept in the session as [id, full_name, email, role].
 */
final class Auth
{
    public const ROLE_GUEST   = 'guest';
    public const ROLE_STUDENT = 'student';
    public const ROLE_ADMIN   = 'admin';

    private const SESSION_KEY = 'user';

    /** @return array{id: int, full_name: string, email: string, role: string}|null */
    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): string
    {
        return self::user()['role'] ?? self::ROLE_GUEST;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::hasRole(self::ROLE_ADMIN);
    }

    /** @param array<string, mixed> $user a row from the users table */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, [
            'id'        => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email'     => (string) $user['email'],
            'role'      => (string) $user['role'],
        ]);
    }

    public static function logout(): void
    {
        Session::clear();
    }
}
