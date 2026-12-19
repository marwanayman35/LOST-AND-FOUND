<?php

declare(strict_types=1);

namespace App\Core;

/**
 * An observer in the Observer pattern: it reacts to an event (see EventDispatcher).
 */
interface Listener
{
    public function handle(object $event): void;
}
