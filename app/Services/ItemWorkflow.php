<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\EventDispatcher;
use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Models\Item;

/**
 * The life of an item after it is reported:
 *
 *     pending  --verify-->  verified  --resolve (owner)-->  resolved
 *        |                   ^    |
 *        +--reject--> rejected    +--reject--> rejected
 *                        |
 *                        +--verify--> verified
 *
 * (Editing a report sends it back to "pending"; that is done by Item::update.)
 *
 * Every change is announced as an event (Observer pattern), so notifications and the
 * audit log are written by listeners and not by the controllers.
 */
final class ItemWorkflow
{
    /** status => the statuses it may move to */
    public const TRANSITIONS = [
        Item::STATUS_PENDING  => [Item::STATUS_VERIFIED, Item::STATUS_REJECTED],
        Item::STATUS_VERIFIED => [Item::STATUS_REJECTED, Item::STATUS_RESOLVED],
        Item::STATUS_REJECTED => [Item::STATUS_VERIFIED],
        Item::STATUS_RESOLVED => [],
    ];

    private Item $items;
    private EventDispatcher $events;
    private ImageUploader $uploader;

    public function __construct(?Item $items = null, ?EventDispatcher $events = null, ?ImageUploader $uploader = null)
    {
        $this->items    = $items ?? new Item();
        $this->events   = $events ?? EventDispatcher::default();
        $this->uploader = $uploader ?? new ImageUploader();
    }

    public static function canMove(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** @param array<string, mixed> $item */
    public function verify(array $item, ?int $actorId): void
    {
        $this->move($item, Item::STATUS_VERIFIED, $actorId);
    }

    /** @param array<string, mixed> $item */
    public function reject(array $item, ?int $actorId, ?string $reason = null): void
    {
        $this->move($item, Item::STATUS_REJECTED, $actorId, $reason);
    }

    /** @param array<string, mixed> $item */
    public function resolve(array $item, ?int $actorId): void
    {
        $this->move($item, Item::STATUS_RESOLVED, $actorId);
    }

    /** Delete the photo file, then the item, then tell the listeners. @param array<string, mixed> $item */
    public function delete(array $item, ?int $actorId): void
    {
        $this->uploader->delete($item['image_path'] ?? null);
        $this->items->delete((int) $item['id']);

        $this->events->dispatch(new ItemDeleted($item, $actorId));
    }

    /**
     * @param  array<string, mixed> $item
     * @throws WorkflowException when the move is not allowed (e.g. verifying a returned item)
     */
    private function move(array $item, string $to, ?int $actorId, ?string $note = null): void
    {
        $from = (string) $item['status'];
        if (!self::canMove($from, $to)) {
            throw new WorkflowException("A {$from} item cannot become {$to}.");
        }

        $note = ($note === null || trim($note) === '') ? null : mb_substr(trim($note), 0, 255);
        $this->items->setStatus((int) $item['id'], $to, $note);

        $this->events->dispatch(new ItemStatusChanged($item, $from, $to, $actorId, $note));
    }
}
