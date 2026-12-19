<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Core\Listener;
use App\Events\ItemStatusChanged;
use App\Models\Item;
use App\Models\Notification;
use App\Services\Matching\ItemMatcher;

/**
 * Observer: when an item becomes visible (verified), the owners of its possible matches
 * are told right away, so a student who lost a phone hears about a found phone without searching.
 */
final class NotifyMatchingOwners implements Listener
{
    private Notification $notifications;
    private ?ItemMatcher $matcher;

    public function __construct(?Notification $notifications = null, ?ItemMatcher $matcher = null)
    {
        $this->notifications = $notifications ?? new Notification();
        $this->matcher = $matcher;
    }

    public function handle(object $event): void
    {
        if (!$event instanceof ItemStatusChanged || $event->newStatus !== Item::STATUS_VERIFIED) {
            return;
        }

        $item = $event->updatedItem();
        $this->matcher ??= ItemMatcher::fromConfig(new Item());

        $alreadyTold = [];
        foreach ($this->matcher->matchesFor($item) as $match) {
            $matchOwner = (int) $match['user_id'];
            if ($matchOwner === (int) $item['user_id'] || isset($alreadyTold[$matchOwner])) {
                continue;  // never tell people about their own items, and only once each
            }
            $alreadyTold[$matchOwner] = true;

            $this->notifications->create(
                $matchOwner,
                (int) $item['id'],
                'Possible match for your item "' . $match['title'] . '": a ' . $item['type']
                    . ' item "' . $item['title'] . '" was just posted.'
            );
        }
    }
}
