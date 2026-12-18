<?php

/*
 * bootstrap.php
 * Prepares the application: class autoloading, settings, errors, time zone and session.
 * Loaded by public/index.php (the website) and by tests/bootstrap.php (PHPUnit).
 */

declare(strict_types=1);

// ---- 1. Autoloading ----
// Composer's autoloader when it is installed, otherwise a small PSR-4 autoloader:
// the class App\Core\Router lives in app/Core/Router.php.
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

// View helpers: e(), url(), csrf_field(), old() ...
require_once __DIR__ . '/Core/helpers.php';

// ---- 2. Settings ----
App\Core\Config::load(require __DIR__ . '/../config/app.php');

// ---- 3. Errors and time zone ----
error_reporting(E_ALL);
ini_set('display_errors', App\Core\Config::get('app.debug') ? '1' : '0');
date_default_timezone_set(App\Core\Config::get('app.timezone', 'UTC'));
