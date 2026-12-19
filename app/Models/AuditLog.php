<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

/** The audit_log table: who did what and when (written by the WriteAuditLog listener). */
final class AuditLog extends Model
{
    protected const TABLE = 'audit_log';

    public function record(?int $actorId, string $action, string $subjectType, int $subjectId, string $description): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (actor_id, action, subject_type, subject_id, description) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$actorId, $action, $subjectType, $subjectId, mb_substr($description, 0, 255)]);

        return (int) $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> newest first, with the name of the person who did it */
    public function latest(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT audit_log.*, users.full_name AS actor_name
             FROM audit_log
             LEFT JOIN users ON users.id = audit_log.actor_id
             ORDER BY audit_log.created_at DESC, audit_log.id DESC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
