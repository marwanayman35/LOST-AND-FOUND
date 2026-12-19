<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Listener;

/** Test helper for EventDispatcherTest: counts how often it is built and called. */
final class CountingListener implements Listener
{
    public static int $created = 0;
    public static int $handled = 0;

    public function __construct()
    {
        self::$created++;
    }

    public function handle(object $event): void
    {
        self::$handled++;
    }
}
