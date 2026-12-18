<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;

/**
 * An in-memory SQLite database with the same tables as MySQL (simplified types),
 * so tests are fast and never change the real data.
 */
final class TestDatabase
{
    public static function create(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec(
            "CREATE TABLE users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name     TEXT NOT NULL,
                student_id    TEXT NULL,
                email         TEXT NOT NULL UNIQUE,
                phone         TEXT NULL,
                password_hash TEXT NOT NULL,
                role          TEXT NOT NULL DEFAULT 'student',
                is_active     INTEGER NOT NULL DEFAULT 1,
                created_at    TEXT DEFAULT CURRENT_TIMESTAMP
            )"
        );

        $pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE)');
        $pdo->exec("INSERT INTO categories (id, name) VALUES (1, 'Electronics'), (2, 'Phones'), (3, 'Keys')");

        $pdo->exec('CREATE TABLE locations (id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE)');
        $pdo->exec("INSERT INTO locations (id, name) VALUES (1, 'Main Library'), (2, 'Cafeteria'), (3, 'Main Gate')");

        $pdo->exec(
            "CREATE TABLE items (
                id               INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id          INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                type             TEXT NOT NULL,
                title            TEXT NOT NULL,
                description      TEXT NOT NULL,
                category_id      INTEGER NOT NULL REFERENCES categories(id),
                location_id      INTEGER NOT NULL REFERENCES locations(id),
                location_details TEXT NULL,
                item_date        TEXT NOT NULL,
                image_path       TEXT NULL,
                status           TEXT NOT NULL DEFAULT 'pending',
                admin_note       TEXT NULL,
                created_at       TEXT DEFAULT CURRENT_TIMESTAMP
            )"
        );

        $pdo->exec(
            "CREATE TABLE notifications (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                item_id    INTEGER NULL REFERENCES items(id) ON DELETE SET NULL,
                message    TEXT NOT NULL,
                is_read    INTEGER NOT NULL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )"
        );

        $pdo->exec(
            "CREATE TABLE audit_log (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_id     INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                action       TEXT NOT NULL,
                subject_type TEXT NOT NULL,
                subject_id   INTEGER NOT NULL,
                description  TEXT NOT NULL,
                created_at   TEXT DEFAULT CURRENT_TIMESTAMP
            )"
        );

        // SQLite only checks foreign keys (and ON DELETE CASCADE) when this is switched on
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec(
            "CREATE TABLE menus (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                title      TEXT NOT NULL,
                url        TEXT NULL,
                parent_id  INTEGER NULL REFERENCES menus(id) ON DELETE CASCADE,
                sort_order INTEGER NOT NULL DEFAULT 0,
                visible_to TEXT NOT NULL DEFAULT 'all',
                is_active  INTEGER NOT NULL DEFAULT 1,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )"
        );

        return $pdo;
    }

    /**
     * Add an item and give back its id. Only the values that differ from the defaults need to be given.
     *
     * @param array<string, mixed> $values
     */
    public static function addItem(PDO $pdo, array $values = []): int
    {
        $row = $values + [
            'user_id'     => 1,
            'type'        => 'lost',
            'title'       => 'Black phone',
            'description' => 'A black phone in a clear case.',
            'category_id' => 2,
            'location_id' => 1,
            'item_date'   => '2026-10-10',
            'status'      => 'verified',
            'created_at'  => '2026-10-10 10:00:00',
        ];

        $stmt = $pdo->prepare(
            'INSERT INTO items (' . implode(', ', array_keys($row)) . ')'
            . ' VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')'
        );
        $stmt->execute(array_values($row));

        return (int) $pdo->lastInsertId();
    }

    /** Add a menu item and give back its id. */
    public static function addMenu(
        PDO $pdo,
        string $title,
        ?int $parentId = null,
        string $visibleTo = 'all',
        int $sortOrder = 0,
        int $isActive = 1,
        ?string $url = 'page.php'
    ): int {
        $stmt = $pdo->prepare(
            'INSERT INTO menus (title, url, parent_id, sort_order, visible_to, is_active) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $url, $parentId, $sortOrder, $visibleTo, $isActive]);

        return (int) $pdo->lastInsertId();
    }

    /** Add a user and give back its id. */
    public static function addUser(
        PDO $pdo,
        string $email,
        string $password,
        string $role = 'student',
        int $isActive = 1
    ): int {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute(['Test User', $email, password_hash($password, PASSWORD_DEFAULT), $role, $isActive]);

        return (int) $pdo->lastInsertId();
    }
}
