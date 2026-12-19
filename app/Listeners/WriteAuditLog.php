<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Core\Listener;
use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Events\UserStatusChanged;
use App\Models\AuditLog;
use App\Models\Item;

/**
 * Observer: writes one line in the audit log for every change, so admins can see
 * who verified, rejected, returned, deleted or blocked what, and when.
 */
final class WriteAuditLog implements Listener
{
    private AuditLog $log;

    public function __construct(?AuditLog $log = null)
    {
        $this->log = $log ?? new AuditLog();
    }

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof ItemStatusChanged => $this->log->record(
                $event->actorId,
                'item.' . $event->newStatus,
                'item',
                (int) $event->item['id'],
                $this->statusText($event)
            ),
            $event instanceof ItemDeleted => $this->log->record(
                $event->actorId,
                'item.deleted',
                'item',
                (int) $event->item['id'],
                'Deleted ' . $event->item['type'] . ' item "' . $event->item['title'] . '"'
                    . ($event->byOwner() ? ' (by its owner)' : '')
            ),
            $event instanceof UserStatusChanged => $this->log->record(
                $event->actorId,
                $event->isActive ? 'user.unblocked' : 'user.blocked',
                'user',
                (int) $event->user['id'],
                ($event->isActive ? 'Unblocked ' : 'Blocked ')
                    . $event->user['full_name'] . ' (' . $event->user['email'] . ')'
            ),
            default => null,
        };
    }

    private function statusText(ItemStatusChanged $event): string
    {
        $title = '"' . $event->item['title'] . '"';

        return match ($event->newStatus) {
            Item::STATUS_VERIFIED => "Verified {$title}",
            Item::STATUS_REJECTED => "Rejected {$title}" . ($event->note ? " - reason: {$event->note}" : ''),
            Item::STATUS_RESOLVED => "Marked {$title} as returned",
            default               => "Changed {$title} from {$event->oldStatus} to {$event->newStatus}",
        };
    }
}
