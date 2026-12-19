<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Base class of every model (one model = one database table).
 * Child classes set TABLE and add their own queries.
 * All queries use prepared statements with "?" placeholders.
 */
abstract class Model
{
    /** The table name, e.g. 'users'. Set by each child class. */
    protected const TABLE = '';

    protected PDO $db;

    /** A PDO connection can be passed in (the tests use SQLite); otherwise the shared one is used. */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->pdo();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM ' . static::TABLE . ' WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function all(string $orderBy = 'id'): array
    {
        // Column names cannot be "?" placeholders, so only simple names are allowed here
        if (!preg_match('/^[a-z_]+( (ASC|DESC))?$/i', $orderBy)) {
            $orderBy = 'id';
        }

        return $this->db->query('SELECT * FROM ' . static::TABLE . ' ORDER BY ' . $orderBy)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ' . static::TABLE . ' WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM ' . static::TABLE)->fetchColumn();
    }
}
