<?php

/*
 * Prepares PHPUnit: loads the app (autoloader, settings, helpers) without starting a web session.
 * The tests never touch the real MySQL database: they use an in-memory SQLite database
 * (see tests/Support/TestDatabase.php).
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$_SESSION = [];
