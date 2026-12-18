<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protection against CSRF (another website secretly sending a form in the user's name).
 * Every form includes a secret token from the session; the Router rejects POST requests
 * whose token is missing or wrong.
 */
final class Csrf
{
    /** The name of the hidden form field */
    public const FIELD = '_token';

    /** Where the token is kept in the session */
    public const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public static function verify(mixed $token): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        return is_string($token)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $token);
    }
}
