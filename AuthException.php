<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Thrown when a login fails. The message is safe to show to the user. */
final class AuthException extends RuntimeException
{
}
