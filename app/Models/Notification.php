<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

/** The notifications table: short messages for one user (written by the Observer listeners). */
final class Notification extends Model
{
    protected const TABLE = 'notifications';

    public function create(int $userId, ?int $itemId, string $message): int
    {
        $stmt = $this->db->prepare('INSERT INTO notifications (user_id, item_id, message) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $itemId, mb_substr($message, 0, 255)]);

        return (int) $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> newest first */
    public function forUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
    }
}
