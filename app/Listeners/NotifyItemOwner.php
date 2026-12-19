<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Core\Listener;
use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Models\Item;
use App\Models\Notification;

/**
 * Observer: tells the owner of an item when SOMEONE ELSE (an admin) changed or removed it.
 */
final class NotifyItemOwner implements Listener
{
    private Notification $notifications;

    public function __construct(?Notification $notifications = null)
    {
        $this->notifications = $notifications ?? new Notification();
    }

    public function handle(object $event): void
    {
        if ($event instanceof ItemStatusChanged) {
            $this->statusChanged($event);
        } elseif ($event instanceof ItemDeleted && !$event->byOwner()) {
            // The item is gone, so the message is not linked to it
            $this->notifications->create(
                (int) $event->item['user_id'],
                null,
                'Your report "' . $event->item['title'] . '" was removed by an admin.'
            );
        }
    }

    private function statusChanged(ItemStatusChanged $event): void
    {
        $ownerId = (int) $event->item['user_id'];
        if ($event->actorId === $ownerId) {
            return;  // the owner made the change, no need to tell them
        }

        $title = '"' . $event->item['title'] . '"';
        $message = match ($event->newStatus) {
            Item::STATUS_VERIFIED => "Your report {$title} was verified and is now visible to everyone.",
            Item::STATUS_REJECTED => "Your report {$title} was rejected."
                . ($event->note !== null && $event->note !== '' ? ' Reason: ' . $event->note : ''),
            default               => "The status of your report {$title} changed to {$event->newStatus}.",
        };

        $this->notifications->create($ownerId, (int) $event->item['id'], $message);
    }
}
