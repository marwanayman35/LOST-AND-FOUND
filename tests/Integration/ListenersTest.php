<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Events\UserStatusChanged;
use App\Listeners\NotifyItemOwner;
use App\Listeners\NotifyMatchingOwners;
use App\Listeners\WriteAuditLog;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Notification;
use App\Models\User;
use App\Services\Matching\ItemMatcher;
use App\Services\Matching\RuleBasedMatching;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

/** The Observer pattern's listeners: notifications and the audit log. */
final class ListenersTest extends TestCase
{
    private PDO $pdo;
    private Item $items;
    private Notification $notifications;
    private int $ownerId;
    private int $adminId;

    protected function setUp(): void
    {
        $this->pdo           = TestDatabase::create();
        $this->items         = new Item($this->pdo);
        $this->notifications = new Notification($this->pdo);
        $this->ownerId       = TestDatabase::addUser($this->pdo, 'owner@campus.edu', 'secret123');
        $this->adminId       = TestDatabase::addUser($this->pdo, 'admin@campus.edu', 'secret123', 'admin');
    }

    /** @param array<string, mixed> $values */
    private function item(array $values = []): array
    {
        $id = TestDatabase::addItem($this->pdo, $values + ['user_id' => $this->ownerId, 'title' => 'Black phone']);

        return $this->items->find($id);
    }

    /** @return list<string> the messages of one user, newest first */
    private function messages(int $userId): array
    {
        return array_column($this->notifications->forUser($userId), 'message');
    }

    // ---- NotifyItemOwner ----

    public function testOwnerIsToldWhenTheAdminVerifies(): void
    {
        $item = $this->item(['status' => 'pending']);

        (new NotifyItemOwner($this->notifications))
            ->handle(new ItemStatusChanged($item, 'pending', 'verified', $this->adminId));

        $this->assertSame(
            ['Your report "Black phone" was verified and is now visible to everyone.'],
            $this->messages($this->ownerId)
        );
        $this->assertSame((int) $item['id'], (int) $this->notifications->forUser($this->ownerId)[0]['item_id']);
    }

    public function testOwnerIsToldWhyTheReportWasRejected(): void
    {
        $listener = new NotifyItemOwner($this->notifications);
        $item = $this->item(['status' => 'pending']);

        $listener->handle(new ItemStatusChanged($item, 'pending', 'rejected', $this->adminId, 'No photo'));
        $listener->handle(new ItemStatusChanged($item, 'pending', 'rejected', $this->adminId));

        $this->assertSame([
            'Your report "Black phone" was rejected.',
            'Your report "Black phone" was rejected. Reason: No photo',
        ], $this->messages($this->ownerId));
    }

    public function testOwnerIsNotToldAboutTheirOwnChanges(): void
    {
        $listener = new NotifyItemOwner($this->notifications);
        $item = $this->item();

        $listener->handle(new ItemStatusChanged($item, 'verified', 'resolved', $this->ownerId));
        $listener->handle(new ItemDeleted($item, $this->ownerId));

        $this->assertSame([], $this->messages($this->ownerId));
    }

    public function testOwnerIsToldWhenAnAdminDeletesTheReport(): void
    {
        $item = $this->item();
        $this->items->delete((int) $item['id']);

        (new NotifyItemOwner($this->notifications))->handle(new ItemDeleted($item, $this->adminId));

        $this->assertSame(['Your report "Black phone" was removed by an admin.'], $this->messages($this->ownerId));
        $this->assertNull($this->notifications->forUser($this->ownerId)[0]['item_id'], 'the item is gone');
    }

    // ---- NotifyMatchingOwners ----

    public function testOwnersOfMatchingItemsAreToldOnceEach(): void
    {
        $finderId = TestDatabase::addUser($this->pdo, 'finder@campus.edu', 'secret123');
        $this->item(['type' => 'lost', 'title' => 'My phone', 'item_date' => '2026-10-09']);
        $this->item(['type' => 'lost', 'title' => 'My other phone', 'item_date' => '2026-10-10']);
        $found = $this->item(
            ['user_id' => $finderId, 'type' => 'found', 'title' => 'Found phone', 'status' => 'pending']
        );
        $this->items->setStatus((int) $found['id'], 'verified');

        $listener = new NotifyMatchingOwners(
            $this->notifications,
            new ItemMatcher(new RuleBasedMatching($this->items))
        );
        $listener->handle(new ItemStatusChanged($found, 'pending', 'verified', $this->adminId));

        $messages = $this->messages($this->ownerId);
        $this->assertCount(1, $messages, 'two matching items, but the owner is told once');
        $this->assertStringContainsString('a found item "Found phone" was just posted', $messages[0]);
        $this->assertSame([], $this->messages($finderId), 'the finder is not told about their own item');
    }

    public function testOnlyVerifyingLooksForMatches(): void
    {
        $this->item(['type' => 'lost']);
        $finderId = TestDatabase::addUser($this->pdo, 'f@campus.edu', 'secret123');
        $found = $this->item(['type' => 'found', 'user_id' => $finderId]);

        $listener = new NotifyMatchingOwners(
            $this->notifications,
            new ItemMatcher(new RuleBasedMatching($this->items))
        );
        $listener->handle(new ItemStatusChanged($found, 'pending', 'rejected', $this->adminId));
        $listener->handle(new ItemDeleted($found, $this->adminId));

        $this->assertSame(0, $this->notifications->count());
    }

    // ---- WriteAuditLog ----

    public function testEveryChangeIsWrittenToTheAuditLog(): void
    {
        $log = new AuditLog($this->pdo);
        $listener = new WriteAuditLog($log);
        $item = $this->item();
        $user = (new User($this->pdo))->find($this->ownerId);

        $listener->handle(new ItemStatusChanged($item, 'pending', 'verified', $this->adminId));
        $listener->handle(new ItemStatusChanged($item, 'verified', 'rejected', $this->adminId, 'Duplicate'));
        $listener->handle(new ItemStatusChanged($item, 'verified', 'resolved', $this->ownerId));
        $listener->handle(new ItemDeleted($item, $this->ownerId));
        $listener->handle(new UserStatusChanged($user, false, $this->adminId));
        $listener->handle(new \stdClass());

        $entries = array_reverse($log->latest());
        $this->assertSame(
            ['item.verified', 'item.rejected', 'item.resolved', 'item.deleted', 'user.blocked'],
            array_column($entries, 'action')
        );
        $this->assertSame([
            'Verified "Black phone"',
            'Rejected "Black phone" - reason: Duplicate',
            'Marked "Black phone" as returned',
            'Deleted lost item "Black phone" (by its owner)',
            'Blocked Test User (owner@campus.edu)',
        ], array_column($entries, 'description'));
        $this->assertSame('Test User', $entries[0]['actor_name']);
    }

    // ---- Notification model ----

    public function testUnreadCountAndMarkAllRead(): void
    {
        $this->notifications->create($this->ownerId, null, 'One');
        $this->notifications->create($this->ownerId, null, 'Two');
        $this->notifications->create($this->adminId, null, 'For someone else');

        $this->assertSame(2, $this->notifications->unreadCount($this->ownerId));

        $this->notifications->markAllRead($this->ownerId);

        $this->assertSame(0, $this->notifications->unreadCount($this->ownerId));
        $this->assertSame(1, $this->notifications->unreadCount($this->adminId), 'other users are not touched');
    }
}
