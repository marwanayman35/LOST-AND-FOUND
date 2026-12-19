<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\EventDispatcher;
use App\Core\Listener;
use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Models\Item;
use App\Services\ImageUploader;
use App\Services\ItemWorkflow;
use App\Services\WorkflowException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

/** Item status changes (the state machine) and the events they announce. */
final class ItemWorkflowTest extends TestCase
{
    private PDO $pdo;
    private Item $items;
    private ItemWorkflow $workflow;
    /** @var list<object> */
    private array $seen = [];
    private int $ownerId;
    private int $adminId;

    protected function setUp(): void
    {
        $this->pdo     = TestDatabase::create();
        $this->items   = new Item($this->pdo);
        $this->ownerId = TestDatabase::addUser($this->pdo, 'owner@campus.edu', 'secret123');
        $this->adminId = TestDatabase::addUser($this->pdo, 'admin@campus.edu', 'secret123', 'admin');

        // A dispatcher with one listener that only remembers the events
        $events = new EventDispatcher();
        $seen = &$this->seen;
        $recorder = new class ($seen) implements Listener {
            /** @param list<object> $seen */
            public function __construct(private array &$seen)
            {
            }

            public function handle(object $event): void
            {
                $this->seen[] = $event;
            }
        };
        $events->listen(ItemStatusChanged::class, $recorder);
        $events->listen(ItemDeleted::class, $recorder);

        $uploader = new ImageUploader(sys_get_temp_dir(), 1024, ['png'], fn (): bool => true);
        $this->workflow = new ItemWorkflow($this->items, $events, $uploader);
    }

    private function item(string $status): array
    {
        $id = TestDatabase::addItem($this->pdo, ['user_id' => $this->ownerId, 'status' => $status]);

        return $this->items->find($id);
    }

    /** Every pair of statuses: is the move allowed? */
    #[DataProvider('moves')]
    public function testAllowedMoves(string $from, string $to, bool $allowed): void
    {
        $this->assertSame($allowed, ItemWorkflow::canMove($from, $to));
    }

    /** @return array<string, array{string, string, bool}> */
    public static function moves(): array
    {
        return [
            'pending -> verified'  => ['pending', 'verified', true],
            'pending -> rejected'  => ['pending', 'rejected', true],
            'pending -> resolved'  => ['pending', 'resolved', false],
            'verified -> rejected' => ['verified', 'rejected', true],
            'verified -> resolved' => ['verified', 'resolved', true],
            'verified -> verified' => ['verified', 'verified', false],
            'rejected -> verified' => ['rejected', 'verified', true],
            'rejected -> resolved' => ['rejected', 'resolved', false],
            'resolved -> verified' => ['resolved', 'verified', false],
            'resolved -> rejected' => ['resolved', 'rejected', false],
            'unknown -> verified'  => ['lost-in-space', 'verified', false],
        ];
    }

    public function testVerifyClearsTheOldNoteAndAnnouncesIt(): void
    {
        $item = $this->item('rejected');
        $this->pdo->exec("UPDATE items SET admin_note = 'Blurry photo' WHERE id = {$item['id']}");
        $item = $this->items->find((int) $item['id']);

        $this->workflow->verify($item, $this->adminId);

        $saved = $this->items->find((int) $item['id']);
        $this->assertSame('verified', $saved['status']);
        $this->assertNull($saved['admin_note']);

        $this->assertCount(1, $this->seen);
        $event = $this->seen[0];
        $this->assertInstanceOf(ItemStatusChanged::class, $event);
        $this->assertSame(
            ['rejected', 'verified', $this->adminId],
            [$event->oldStatus, $event->newStatus, $event->actorId]
        );
        $this->assertSame('verified', $event->updatedItem()['status']);
    }

    public function testRejectSavesATrimmedReason(): void
    {
        $item = $this->item('pending');

        $this->workflow->reject($item, $this->adminId, '  Please add a photo  ');

        $this->assertSame('Please add a photo', $this->items->find((int) $item['id'])['admin_note']);
        $this->assertSame('Please add a photo', $this->seen[0]->note);
    }

    public function testAnEmptyReasonIsSavedAsNull(): void
    {
        $item = $this->item('verified');

        $this->workflow->reject($item, $this->adminId, '   ');

        $this->assertNull($this->items->find((int) $item['id'])['admin_note']);
        $this->assertNull($this->seen[0]->note);
    }

    public function testResolve(): void
    {
        $item = $this->item('verified');

        $this->workflow->resolve($item, $this->ownerId);

        $this->assertSame('resolved', $this->items->find((int) $item['id'])['status']);
        $this->assertSame($this->ownerId, $this->seen[0]->actorId);
    }

    public function testAForbiddenMoveChangesNothingAndAnnouncesNothing(): void
    {
        $item = $this->item('resolved');

        try {
            $this->workflow->verify($item, $this->adminId);
            $this->fail('A returned item must not be verified again.');
        } catch (WorkflowException $error) {
            $this->assertSame('A resolved item cannot become verified.', $error->getMessage());
        }

        $this->assertSame('resolved', $this->items->find((int) $item['id'])['status']);
        $this->assertSame([], $this->seen);
    }

    public function testDeleteRemovesTheItemAndAnnouncesWhoDidIt(): void
    {
        $item = $this->item('verified');

        $this->workflow->delete($item, $this->adminId);

        $this->assertNull($this->items->find((int) $item['id']));
        $this->assertInstanceOf(ItemDeleted::class, $this->seen[0]);
        $this->assertFalse($this->seen[0]->byOwner());
        $this->assertTrue((new ItemDeleted($item, $this->ownerId))->byOwner());
    }
}
