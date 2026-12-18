<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * The users table: students and admins.
 * is_active = 1 means the account works, 0 means an admin blocked it.
 */
final class User extends Model
{
    protected const TABLE = 'users';

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function isActive(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT is_active FROM users WHERE id = ?');
        $stmt->execute([$id]);

        return (int) $stmt->fetchColumn() === 1;
    }

    /**
     * Create a student account and give back its new id.
     * The password must already be hashed (see AuthService::register).
     *
     * @param array{full_name: string, email: string, password_hash: string,
     *              student_id?: ?string, phone?: ?string} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, student_id, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['full_name'],
            $this->nullIfEmpty($data['student_id'] ?? null),
            $data['email'],
            $this->nullIfEmpty($data['phone'] ?? null),
            $data['password_hash'],
            'student',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> every user, newest first, with how many items each one reported */
    public function allWithItemCount(): array
    {
        return $this->db->query(
            'SELECT users.*, (SELECT COUNT(*) FROM items WHERE items.user_id = users.id) AS item_count
             FROM users
             ORDER BY users.created_at DESC, users.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Block (false) or unblock (true) an account. */
    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    private function nullIfEmpty(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }
}
