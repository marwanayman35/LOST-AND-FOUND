<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Design pattern: OBSERVER
 *
 * Code that changes something (e.g. an admin verifies an item) only announces it:
 *     $events->dispatch(new ItemStatusChanged(...));
 * The dispatcher then calls every listener (observer) registered for that event,
 * e.g. "notify the owner" and "write the audit log". The controller does not know
 * the listeners, so new reactions can be added in app/events.php without touching it.
 */
final class EventDispatcher
{
    /** @var array<class-string, list<Listener|class-string<Listener>>> */
    private array $listeners = [];

    private static ?EventDispatcher $default = null;

    /**
     * The dispatcher with the listeners from app/events.php (built once per request).
     */
    public static function default(): self
    {
        if (self::$default === null) {
            self::$default = new self();
            /** @var array<class-string, list<class-string<Listener>>> $map */
            $map = require __DIR__ . '/../events.php';
            foreach ($map as $event => $listeners) {
                foreach ($listeners as $listener) {
                    self::$default->listen($event, $listener);
                }
            }
        }

        return self::$default;
    }

    /** Use another dispatcher as the default (tests use an empty one). */
    public static function useDefault(?self $dispatcher): void
    {
        self::$default = $dispatcher;
    }

    /**
     * Register a listener for an event class.
     * A class name is only turned into an object when the event really happens.
     *
     * @param class-string                     $event
     * @param Listener|class-string<Listener> $listener
     */
    public function listen(string $event, Listener|string $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    /** @return list<Listener|class-string<Listener>> */
    public function listenersFor(string $event): array
    {
        return $this->listeners[$event] ?? [];
    }

    /** Tell every listener of this event what happened, in the order they were registered. */
    public function dispatch(object $event): void
    {
        foreach ($this->listenersFor($event::class) as $index => $listener) {
            if (is_string($listener)) {
                $listener = new $listener();
                $this->listeners[$event::class][$index] = $listener;
            }
            $listener->handle($event);
        }
    }
}
