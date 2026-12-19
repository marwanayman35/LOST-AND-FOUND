<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\EventDispatcher;
use App\Core\Listener;
use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Events\UserStatusChanged;
use App\Listeners\NotifyItemOwner;
use App\Listeners\NotifyMatchingOwners;
use App\Listeners\WriteAuditLog;
use PHPUnit\Framework\TestCase;
use stdClass;

/** The Observer pattern's subject: listeners are told about events. */
final class EventDispatcherTest extends TestCase
{
    /** A listener that writes down what it saw. */
    private static function recorder(string $name, array &$log): Listener
    {
        return new class ($name, $log) implements Listener {
            /** @param list<string> $log */
            public function __construct(private string $name, private array &$log)
            {
            }

            public function handle(object $event): void
            {
                $this->log[] = $this->name . ':' . $event::class;
            }
        };
    }

    public function testListenersRunInOrderOnlyForTheirEvent(): void
    {
        $log = [];
        $events = new EventDispatcher();
        $events->listen(stdClass::class, self::recorder('first', $log));
        $events->listen(stdClass::class, self::recorder('second', $log));
        $events->listen(ItemDeleted::class, self::recorder('other', $log));

        $events->dispatch(new stdClass());

        $this->assertSame(['first:stdClass', 'second:stdClass'], $log);
    }

    public function testAnEventWithoutListenersDoesNothing(): void
    {
        $events = new EventDispatcher();
        $events->dispatch(new stdClass());

        $this->assertSame([], $events->listenersFor(stdClass::class));
    }

    public function testClassNamesAreCreatedOnlyWhenTheEventHappens(): void
    {
        CountingListener::$created = 0;
        CountingListener::$handled = 0;

        $events = new EventDispatcher();
        $events->listen(stdClass::class, CountingListener::class);
        $this->assertSame(0, CountingListener::$created, 'nothing is built before the event');

        $events->dispatch(new stdClass());
        $events->dispatch(new stdClass());

        $this->assertSame(1, CountingListener::$created, 'built once, then reused');
        $this->assertSame(2, CountingListener::$handled);
    }

    public function testTheEventsFileWiresTheListeners(): void
    {
        /** @var array<class-string, list<class-string>> $map */
        $map = require __DIR__ . '/../../../app/events.php';

        $this->assertSame(
            [NotifyItemOwner::class, NotifyMatchingOwners::class, WriteAuditLog::class],
            $map[ItemStatusChanged::class]
        );
        $this->assertContains(WriteAuditLog::class, $map[ItemDeleted::class]);
        $this->assertContains(WriteAuditLog::class, $map[UserStatusChanged::class]);

        foreach ($map as $listeners) {
            foreach ($listeners as $listener) {
                $this->assertContains(
                    Listener::class,
                    class_implements($listener),
                    "{$listener} must implement Listener"
                );
            }
        }
    }
}
