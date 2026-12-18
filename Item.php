<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * The items table: every lost or found report.
 *
 * Status life cycle:
 *   pending  -> verified (an admin approved it, everyone can see it)
 *   pending  -> rejected (an admin refused it, with a note)
 *   verified -> resolved (the owner marked it as returned)
 * Editing an item sends it back to "pending" for a new admin check.
 */
final class Item extends Model
{
    protected const TABLE = 'items';

    public const TYPE_LOST  = 'lost';
    public const TYPE_FOUND = 'found';

    public const STATUS_PENDING  = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_RESOLVED = 'resolved';

    /** Every status, in the order an item moves through them. */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_VERIFIED, self::STATUS_REJECTED, self::STATUS_RESOLVED];

    /** The fields a student fills in the report form. */
    public const FIELDS = [
        'type', 'title', 'description', 'category_id', 'location_id', 'location_details', 'item_date',
    ];

    /** Items with their category and location names (used by most queries). */
    private const SELECT_WITH_NAMES =
        'SELECT items.*, categories.name AS category_name, locations.name AS location_name
         FROM items
         JOIN categories ON categories.id = items.category_id
         JOIN locations  ON locations.id  = items.location_id';

    /**
     * One item with its category and location names and the reporter's contact details.
     *
     * @return array<string, mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT items.*,
                    categories.name AS category_name,
                    locations.name  AS location_name,
                    users.full_name AS owner_name,
                    users.email     AS owner_email,
                    users.phone     AS owner_phone
             FROM items
             JOIN categories ON categories.id = items.category_id
             JOIN locations  ON locations.id  = items.location_id
             JOIN users      ON users.id      = items.user_id
             WHERE items.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> the newest verified items */
    public function latestVerified(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_NAMES . ' WHERE items.status = ?'
            . ' ORDER BY items.created_at DESC, items.id DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([self::STATUS_VERIFIED]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{lost: int, found: int, returned: int} the numbers on the home page */
    public function stats(): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN type = 'lost'  AND status = 'verified' THEN 1 ELSE 0 END) AS lost,
                SUM(CASE WHEN type = 'found' AND status = 'verified' THEN 1 ELSE 0 END) AS found,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS returned
             FROM items"
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'lost'     => (int) ($row['lost'] ?? 0),
            'found'    => (int) ($row['found'] ?? 0),
            'returned' => (int) ($row['returned'] ?? 0),
        ];
    }

    /**
     * Search the verified items. Every filter is optional.
     *
     * @param  array{q?: string, type?: string, category?: int, location?: int,
     *               date_from?: string, date_to?: string} $filters
     * @return list<array<string, mixed>>
     */
    public function search(array $filters, int $limit = 50): array
    {
        // Start with all verified items; every filled filter adds one " AND ..." condition
        $sql = self::SELECT_WITH_NAMES . ' WHERE items.status = ?';
        $params = [self::STATUS_VERIFIED];

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (items.title LIKE ? OR items.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like);
        }
        if (in_array($filters['type'] ?? '', [self::TYPE_LOST, self::TYPE_FOUND], true)) {
            $sql .= ' AND items.type = ?';
            $params[] = $filters['type'];
        }
        if (($filters['category'] ?? 0) > 0) {
            $sql .= ' AND items.category_id = ?';
            $params[] = $filters['category'];
        }
        if (($filters['location'] ?? 0) > 0) {
            $sql .= ' AND items.location_id = ?';
            $params[] = $filters['location'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $sql .= ' AND items.item_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $sql .= ' AND items.item_date <= ?';
            $params[] = $filters['date_to'];
        }

        $sql .= ' ORDER BY items.created_at DESC, items.id DESC LIMIT ' . max(1, $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> all items of one user, newest first */
    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_NAMES . ' WHERE items.user_id = ? ORDER BY items.created_at DESC, items.id DESC'
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verified items of one type with an item_date between two dates (and optionally one category).
     * The matching strategies use this to get their candidates.
     *
     * @return list<array<string, mixed>>
     */
    public function matchCandidates(
        string $type,
        string $dateFrom,
        string $dateTo,
        ?int $categoryId = null,
        ?int $excludeId = null
    ): array {
        $sql = self::SELECT_WITH_NAMES
            . ' WHERE items.status = ? AND items.type = ? AND items.item_date BETWEEN ? AND ?';
        $params = [self::STATUS_VERIFIED, $type, $dateFrom, $dateTo];

        if ($categoryId !== null) {
            $sql .= ' AND items.category_id = ?';
            $params[] = $categoryId;
        }
        if ($excludeId !== null) {
            $sql .= ' AND items.id <> ?';
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Save a new report. It waits for an admin check ("pending").
     *
     * @param array<string, mixed> $data validated form values
     */
    public function create(int $userId, array $data, ?string $imagePath): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO items (user_id, type, title, description, category_id, location_id, location_details,
                                item_date, image_path, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, ...$this->values($data), $imagePath, self::STATUS_PENDING]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Save the owner's changes. The item goes back to "pending" and the old admin note is removed,
     * because an admin must check the changes again.
     *
     * @param array<string, mixed> $data validated form values
     */
    public function update(int $id, array $data, ?string $imagePath): void
    {
        $stmt = $this->db->prepare(
            'UPDATE items
             SET type = ?, title = ?, description = ?, category_id = ?, location_id = ?,
                 location_details = ?, item_date = ?, image_path = ?, status = ?, admin_note = NULL
             WHERE id = ?'
        );
        $stmt->execute([...$this->values($data), $imagePath, self::STATUS_PENDING, $id]);
    }

    public function markResolved(int $id): void
    {
        $this->setStatus($id, self::STATUS_RESOLVED);
    }

    /** Change the status. The admin note is only kept for rejected items (it says why). */
    public function setStatus(int $id, string $status, ?string $note = null): void
    {
        $note = ($note === null || trim($note) === '') ? null : mb_substr(trim($note), 0, 255);
        $stmt = $this->db->prepare('UPDATE items SET status = ?, admin_note = ? WHERE id = ?');
        $stmt->execute([$status, $status === self::STATUS_REJECTED ? $note : null, $id]);
    }

    /** @return array{pending: int, verified: int, rejected: int, resolved: int} number of items per status */
    public function statusCounts(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        $rows = $this->db
            ->query('SELECT status, COUNT(*) AS total FROM items GROUP BY status')
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']] = (int) $row['total'];
            }
        }

        return $counts;
    }

    /**
     * Items for the admin, with the owner's name. Any status; optional status and type filters.
     *
     * @param  array{status?: string, type?: string} $filters
     * @param  bool $oldestFirst true for the "waiting for your check" list
     * @return list<array<string, mixed>>
     */
    public function adminList(array $filters = [], int $limit = 100, bool $oldestFirst = false): array
    {
        $sql = 'SELECT items.*, users.full_name AS owner_name'
            . ' FROM items JOIN users ON users.id = items.user_id WHERE 1 = 1';
        $params = [];

        if (in_array($filters['status'] ?? '', self::STATUSES, true)) {
            $sql .= ' AND items.status = ?';
            $params[] = $filters['status'];
        }
        if (in_array($filters['type'] ?? '', [self::TYPE_LOST, self::TYPE_FOUND], true)) {
            $sql .= ' AND items.type = ?';
            $params[] = $filters['type'];
        }

        $order = $oldestFirst ? 'ASC' : 'DESC';
        $sql .= " ORDER BY items.created_at {$order}, items.id {$order} LIMIT " . max(1, $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param  array<string, mixed> $data
     * @return list<mixed>
     */
    private function values(array $data): array
    {
        $details = trim((string) ($data['location_details'] ?? ''));

        return [
            (string) $data['type'],
            trim((string) $data['title']),
            trim((string) $data['description']),
            (int) $data['category_id'],
            (int) $data['location_id'],
            $details === '' ? null : $details,
            (string) $data['item_date'],
        ];
    }
}
